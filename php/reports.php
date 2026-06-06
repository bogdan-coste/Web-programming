<?php
/**
 * Reports Page - Aggregated from database.
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
autoLoginFromCookie();
requireAuth();

$pdo = getDatabase();

$stmt = $pdo->query("
    SELECT 
        strftime('%Y-%m', created_at) AS month_label,
        COUNT(*) AS total,
        SUM(CASE WHEN prioritate = 'urgent' THEN 1 ELSE 0 END) AS urgent_count,
        ROUND(AVG(cost_estimat), 2) AS avg_cost
    FROM resource_requests
    WHERE created_at IS NOT NULL
    GROUP BY strftime('%Y-%m', created_at)
    ORDER BY month_label DESC
    LIMIT 6
");
$monthlyReports = $stmt->fetchAll(PDO::FETCH_ASSOC);

$fbStmt = $pdo->query("
    SELECT 
        strftime('%Y-%m', created_at) AS month_label,
        COUNT(*) AS total,
        SUM(CASE WHEN tip_mesaj = 'bug' THEN 1 ELSE 0 END) AS bug_count,
        SUM(CASE WHEN tip_mesaj = 'sugestie' THEN 1 ELSE 0 END) AS suggestion_count,
        SUM(CASE WHEN tip_mesaj = 'intrebare' THEN 1 ELSE 0 END) AS question_count
    FROM feedback
    WHERE created_at IS NOT NULL
    GROUP BY strftime('%Y-%m', created_at)
    ORDER BY month_label DESC
    LIMIT 6
");
$feedbackReports = $fbStmt->fetchAll(PDO::FETCH_ASSOC);

$projectSummary = $pdo->query("
    SELECT status, COUNT(*) AS cnt 
    FROM projects 
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

function monthName(string $ym): string {
    $parts = explode('-', $ym);
    return DateTime::createFromFormat('!m', $parts[1])->format('F') . ' ' . $parts[0];
}

$pageTitle = 'Monthly Reports - Project Manager';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header>
        <h1>Reports Archive</h1>
        <p class="page-subtitle">Monthly aggregated reports generated from live database data.</p>
    </header>

    <div class="dashboard-layout">
        <?php foreach (['activ' => 'Active', 'in_lucru' => 'In Progress', 'inactiv' => 'Inactive'] as $key => $label): ?>
        <div class="widget-card">
            <h3 class="widget-title"><?php echo $label; ?> Projects</h3>
            <p class="widget-value"><?php echo (int)($projectSummary[$key] ?? 0); ?></p>
        </div>
        <?php endforeach; ?>
        <div class="widget-card">
            <h3 class="widget-title">Total Projects</h3>
            <p class="widget-value"><?php echo array_sum($projectSummary); ?></p>
        </div>
    </div>

    <section class="dashboard-wrapper">
        <div class="dashboard-header">
            <h3>Resource Request Reports (Monthly)</h3>
        </div>
        <div class="dashboard-body" style="flex-direction: column;">
            <?php if (empty($monthlyReports)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📊</div>
                    <h3>No resource request data yet</h3>
                    <p>Submit a resource request to generate the first report.</p>
                    <a href="/request-form.php" class="btn btn-primary">Submit Request</a>
                </div>
            <?php else: ?>
            <div class="table-responsive-wrapper">
                <table>
                    <thead>
                        <tr><th>Month</th><th>Total Requests</th><th>Urgent</th><th>Avg. Estimated Cost</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monthlyReports as $r): ?>
                        <tr>
                            <td><strong><?php echo monthName($r['month_label']); ?></strong></td>
                            <td><?php echo (int)$r['total']; ?></td>
                            <td><?php echo (int)$r['urgent_count']; ?></td>
                            <td><?php echo $r['avg_cost'] ? '€' . number_format($r['avg_cost'], 2) : '—'; ?></td>
                            <td><a href="#" class="btn btn-muted" style="font-size: 0.8rem; padding: 6px 12px;">View Details</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="dashboard-wrapper">
        <div class="dashboard-header">
            <h3>Feedback Reports (Monthly)</h3>
        </div>
        <div class="dashboard-body" style="flex-direction: column;">
            <?php if (empty($feedbackReports)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">💬</div>
                    <h3>No feedback data yet</h3>
                    <p>Submit feedback to populate this report.</p>
                    <a href="/feedback-form.php" class="btn btn-primary">Submit Feedback</a>
                </div>
            <?php else: ?>
            <div class="table-responsive-wrapper">
                <table>
                    <thead>
                        <tr><th>Month</th><th>Total</th><th>Bugs</th><th>Suggestions</th><th>Questions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($feedbackReports as $r): ?>
                        <tr>
                            <td><strong><?php echo monthName($r['month_label']); ?></strong></td>
                            <td><?php echo (int)$r['total']; ?></td>
                            <td><?php echo (int)$r['bug_count']; ?></td>
                            <td><?php echo (int)$r['suggestion_count']; ?></td>
                            <td><?php echo (int)$r['question_count']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>

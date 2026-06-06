<?php
/**
 * Widgets Page
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
autoLoginFromCookie();
requireAuth();

$user = getCurrentUser();
$pdo  = getDatabase();

$totalProjects     = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$activeCount       = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'activ'")->fetchColumn();
$inProgressCount   = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'in_lucru'")->fetchColumn();
$highPriorityCount = $pdo->query("SELECT COUNT(*) FROM projects WHERE priority = 'high'")->fetchColumn();
$totalUsers        = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalRequests     = $pdo->query("SELECT COUNT(*) FROM resource_requests")->fetchColumn();
$totalFeedback     = $pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
$latestProject     = $pdo->query("SELECT project_name FROM projects ORDER BY created_at DESC LIMIT 1")->fetchColumn();
$topDept           = $pdo->query("SELECT department, COUNT(*) AS cnt FROM projects WHERE department IS NOT NULL GROUP BY department ORDER BY cnt DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Widgets - Project Manager';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header>
        <h1>Live Widgets</h1>
        <p class="page-subtitle">Real-time project indicators from database.</p>
    </header>

    <div class="dashboard-layout">
        <div class="widget-card">
            <h3 class="widget-title">Active Projects</h3>
            <p class="widget-value"><?php echo $activeCount; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">In Progress</h3>
            <p class="widget-value"><?php echo $inProgressCount; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Critical Tasks</h3>
            <p class="widget-value highlight-danger"><?php echo $highPriorityCount; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Resource Requests</h3>
            <p class="widget-value"><?php echo $totalRequests; ?></p>
        </div>
    </div>

    <div class="dashboard-layout">
        <div class="widget-card">
            <h3 class="widget-title">Total Projects</h3>
            <p class="widget-value"><?php echo $totalProjects; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Registered Users</h3>
            <p class="widget-value"><?php echo $totalUsers; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Feedback Items</h3>
            <p class="widget-value"><?php echo $totalFeedback; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Latest Project</h3>
            <p class="widget-value" style="font-size: 1.2rem; line-height: 1.4;"><?php echo htmlspecialchars($latestProject ?: '—'); ?></p>
        </div>
    </div>

    <?php if ($topDept): ?>
    <div class="dashboard-layout">
        <div class="widget-card widget-card-full">
            <h3 class="widget-title">Top Department</h3>
            <p class="widget-value"><?php echo htmlspecialchars($topDept['department']); ?></p>
            <p style="color: var(--text-muted); margin: 0;"><?php echo (int)$topDept['cnt']; ?> project(s)</p>
        </div>
    </div>
    <?php endif; ?>
</main>
</body>
</html>

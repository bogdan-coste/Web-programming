<?php
/**
 * Alerts Center
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
autoLoginFromCookie();
requireAuth();

$pdo = getDatabase();

$alerts = [];

$highPriorityCount = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE priority = 'high' AND status = 'activ'")->fetchColumn();
if ($highPriorityCount > 0) {
    $alerts[] = [
        'type'    => 'critical',
        'title'   => 'Unresolved High-Priority Projects',
        'message' => "There {$highPriorityCount} high-priority project(s) still in active status. Consider escalating or assigning additional resources."
    ];
}

$totalProjects = (int)$pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
if ($totalProjects === 0) {
    $alerts[] = [
        'type'    => 'warning',
        'title'   => 'No Projects Created',
        'message' => 'The system has no registered projects. Start by creating a new project from the dashboard.'
    ];
}

$inactiveCount = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'inactiv'")->fetchColumn();
if ($inactiveCount > 3) {
    $alerts[] = [
        'type'    => 'warning',
        'title'   => 'Stale Inactive Projects',
        'message' => "There are {$inactiveCount} inactive projects. Consider archiving or reactivating them to keep the dashboard clean."
    ];
}

$noCostCount = (int)$pdo->query("SELECT COUNT(*) FROM resource_requests WHERE cost_estimat IS NULL OR cost_estimat = 0")->fetchColumn();
if ($noCostCount > 0) {
    $alerts[] = [
        'type'    => 'warning',
        'title'   => 'Requests Missing Cost Estimates',
        'message' => "{$noCostCount} resource request(s) have no cost estimate. Accurate budgeting requires cost data."
    ];
}

$urgentCount = (int)$pdo->query("SELECT COUNT(*) FROM resource_requests WHERE prioritate = 'urgent'")->fetchColumn();
if ($urgentCount > 0) {
    $alerts[] = [
        'type'    => 'critical',
        'title'   => 'Urgent Resource Requests Pending',
        'message' => "{$urgentCount} resource request(s) marked as urgent require immediate attention."
    ];
}

$bugCount = (int)$pdo->query("SELECT COUNT(*) FROM feedback WHERE tip_mesaj = 'bug'")->fetchColumn();
if ($bugCount > 0) {
    $alerts[] = [
        'type'    => 'critical',
        'title'   => 'Open Bug Reports',
        'message' => "{$bugCount} bug report(s) have been submitted. Check the feedback section for details."
    ];
}

if (empty($alerts)) {
    $alerts[] = [
        'type'    => 'success',
        'title'   => 'All Systems Normal',
        'message' => 'No critical alerts detected. All projects are on track and the system is healthy.'
    ];
}

$pageTitle = 'System Alerts - Project Manager';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header>
        <h1>Notification & Alert Center</h1>
        <p class="page-subtitle">Automatically generated alerts based on live database state.</p>
    </header>

    <form>
        <?php foreach ($alerts as $alert): ?>
        <fieldset class="alert-<?php echo $alert['type']; ?>">
            <legend><strong><?php echo htmlspecialchars($alert['title']); ?></strong></legend>
            <?php if ($alert['type'] === 'critical'): ?>
                <p style="display: flex; align-items: flex-start; gap: 8px;">
                    <span style="font-size: 1.3rem;">🔴</span>
                    <span><?php echo htmlspecialchars($alert['message']); ?></span>
                </p>
            <?php elseif ($alert['type'] === 'warning'): ?>
                <p style="display: flex; align-items: flex-start; gap: 8px;">
                    <span style="font-size: 1.3rem;">⚠️</span>
                    <span><?php echo htmlspecialchars($alert['message']); ?></span>
                </p>
            <?php else: ?>
                <p style="display: flex; align-items: flex-start; gap: 8px;">
                    <span style="font-size: 1.3rem;">✅</span>
                    <span><?php echo htmlspecialchars($alert['message']); ?></span>
                </p>
            <?php endif; ?>
        </fieldset>
        <?php endforeach; ?>
    </form>
</main>
</body>
</html>

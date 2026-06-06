<?php
/**
 * Stats - General Statistics from database.
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
autoLoginFromCookie();
requireAuth();

$user = getCurrentUser();
$pdo  = getDatabase();

$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$activeCount    = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'activ'")->fetchColumn();
$inactiveCount  = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'inactiv'")->fetchColumn();
$inProgressCount = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'in_lucru'")->fetchColumn();
$highPriorityCount = $pdo->query("SELECT COUNT(*) FROM projects WHERE priority = 'high'")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalRequests = $pdo->query("SELECT COUNT(*) FROM resource_requests")->fetchColumn();
$totalFeedback = $pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
$efficiency = $totalProjects > 0 ? round(($activeCount + $inProgressCount) / $totalProjects * 100) : 0;
$avgTeam = $pdo->query("SELECT ROUND(AVG(team_members), 1) FROM projects")->fetchColumn() ?: 0;

$pageTitle = 'Statistics - Project Manager';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header>
        <h1>General Statistics</h1>
        <p class="page-subtitle">Real-time overview of project management performance.</p>
    </header>

    <div class="dashboard-layout">
        <div class="widget-card">
            <h3 class="widget-title">Total Projects</h3>
            <p class="widget-value"><?php echo $totalProjects; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Active Projects</h3>
            <p class="widget-value"><?php echo $activeCount; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">In Progress</h3>
            <p class="widget-value"><?php echo $inProgressCount; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Inactive</h3>
            <p class="widget-value"><?php echo $inactiveCount; ?></p>
        </div>
    </div>

    <div class="dashboard-layout">
        <div class="widget-card">
            <h3 class="widget-title">Efficiency Rate</h3>
            <p class="widget-value"><?php echo $efficiency; ?>%</p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">High Priority</h3>
            <p class="widget-value highlight-danger"><?php echo $highPriorityCount; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Avg. Team Size</h3>
            <p class="widget-value"><?php echo $avgTeam; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Total Users</h3>
            <p class="widget-value"><?php echo $totalUsers; ?></p>
        </div>
    </div>

    <div class="dashboard-layout">
        <div class="widget-card">
            <h3 class="widget-title">Resource Requests</h3>
            <p class="widget-value"><?php echo $totalRequests; ?></p>
            <p style="color: var(--text-muted); margin: 0; font-size: 0.85rem;">Submitted via request form</p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Feedback Items</h3>
            <p class="widget-value"><?php echo $totalFeedback; ?></p>
            <p style="color: var(--text-muted); margin: 0; font-size: 0.85rem;">Bugs, suggestions, questions</p>
        </div>
    </div>
</main>
</body>
</html>

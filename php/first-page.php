<?php
/**
 * Dashboard - Main Page
 * Displays real project data from the database.
 * Contains XSS vulnerability in SECURITY_MODE='vulnerable'.
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user       = getCurrentUser();
$isLoggedIn = true;

// ---- Fetch real projects from the database ----
$pdo = getDatabase();

// All projects for the current user (or all if admin/teacher)
if (in_array($user['role'], ['admin', 'teacher'])) {
    $stmt = $pdo->query("
        SELECT p.*, u.full_name AS owner_name, u.username AS owner_username
        FROM projects p
        JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT p.*, u.full_name AS owner_name, u.username AS owner_username
        FROM projects p
        JOIN users u ON p.user_id = u.id
        WHERE p.user_id = ?
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$user['id']]);
}
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count stats for sidebar
$activeCount   = count(array_filter($projects, fn($p) => $p['status'] === 'activ'));
$inactiveCount = count(array_filter($projects, fn($p) => $p['status'] === 'inactiv'));
$inProgressCount = count(array_filter($projects, fn($p) => $p['status'] === 'in_lucru'));
$highPriorityCount = count(array_filter($projects, fn($p) => $p['priority'] === 'high'));

// ---- XSS VULNERABILITY: Search feature with unescaped output ----
$searchTerm = $_GET['search'] ?? '';
$searchResults = [];

// --- VULNERABLE VERSION: SQL Injection in search too ---
if (!empty($searchTerm)) {
    if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
        // DELIBERATELY VULNERABLE: SQL Injection in search
        $sql = "SELECT p.*, u.full_name AS owner_name, u.username AS owner_username
                FROM projects p
                JOIN users u ON p.user_id = u.id
                WHERE p.project_name LIKE '%$searchTerm%' OR p.description LIKE '%$searchTerm%'
                ORDER BY p.created_at DESC";
        $searchResults = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // SECURE: Prepared statement
        $stmt = $pdo->prepare("
            SELECT p.*, u.full_name AS owner_name, u.username AS owner_username
            FROM projects p
            JOIN users u ON p.user_id = u.id
            WHERE p.project_name LIKE ? OR p.description LIKE ?
            ORDER BY p.created_at DESC
        ");
        $likeTerm = '%' . $searchTerm . '%';
        $stmt->execute([$likeTerm, $likeTerm]);
        $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Status display helper
function statusBadge(string $status): string {
    return match($status) {
        'activ'    => '<span class="badge badge-active">Active</span>',
        'inactiv'  => '<span class="badge badge-inactive">Inactive</span>',
        'in_lucru' => '<span class="badge badge-progress">In Progress</span>',
        default    => '<span class="badge">' . htmlspecialchars($status) . '</span>',
    };
}

function priorityBadge(string $priority): string {
    return match($priority) {
        'high' => '<span class="badge badge-high">High</span>',
        'med'  => '<span class="badge badge-med">Medium</span>',
        'low'  => '<span class="badge badge-low">Low</span>',
        default => '<span class="badge">' . htmlspecialchars($priority) . '</span>',
    };
}

$pageTitle = 'Project Management System - Dashboard';
require_once __DIR__ . '/includes/header.php';
?>
<main>
    <div class="text-center mb-20">
        <img src="proj-mgr.jpg" alt="Project manager logo" style="max-width: 100%; height: auto; border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
    </div>

    <!-- Search Bar -->
    <div style="max-width: 600px; margin: 0 auto 24px; text-align: center;">
        <form method="get" action="/first-page.php" style="display: flex; gap: 8px;">
            <input type="text" name="search" placeholder="Search projects..."
                   value="<?php echo htmlspecialchars($searchTerm); ?>"
                   style="flex: 1; padding: 10px 16px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">🔍 Search</button>
            <?php if (!empty($searchTerm)): ?>
                <a href="/first-page.php" class="btn btn-muted" style="padding: 10px 16px;">Clear</a>
            <?php endif; ?>
        </form>
        <?php if (!empty($searchTerm)): ?>
            <p style="margin-top: 8px; color: var(--text-muted);">
                Results for: <strong>
                <?php
                // --- XSS VULNERABILITY: Unescaped output ---
                if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
                    // DELIBERATELY VULNERABLE: No escaping
                    echo $searchTerm;
                } else {
                    // SECURE: Escaped output
                    echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8');
                }
                ?>
                </strong> (<?php echo count($searchResults); ?> found)
            </p>
        <?php endif; ?>
    </div>

    <!-- Quick Stats Row -->
    <div class="dashboard-layout">
        <div class="widget-card">
            <h3 class="widget-title">Total Projects</h3>
            <p class="widget-value"><?php echo count($projects); ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Active</h3>
            <p class="widget-value"><?php echo $activeCount; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">In Progress</h3>
            <p class="widget-value"><?php echo $inProgressCount; ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">High Priority</h3>
            <p class="widget-value highlight-danger"><?php echo $highPriorityCount; ?></p>
        </div>
    </div>

    <div class="dashboard-wrapper">

        <div class="dashboard-header">
            <h3>Project Management System - Dashboard</h3>
            <input type="text" class="status-bar" readonly title="Status info"
                   value="Welcome, <?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?>! You are logged in as <?php echo htmlspecialchars($user['role']); ?>.">
        </div>

        <div class="dashboard-body">

            <div class="dashboard-side-menu">
                <strong>Main menu</strong>
                <ul>
                    <li>
                        Active Projects
                        <ol type="A">
                            <li>Maximum Priority</li>
                            <li>Time limit: 24h</li>
                        </ol>
                    </li>
                    <li>Archive 2026</li>
                </ul>
            </div>

            <div class="dashboard-main-content">
                <?php
                $displayProjects = !empty($searchTerm) ? $searchResults : $projects;
                if (empty($displayProjects)):
                ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <h3>No projects yet</h3>
                        <p>Create your first project to get started.</p>
                        <a href="/second-page.php" class="btn btn-primary">+ Add New Project</a>
                    </div>
                <?php else: ?>
                <div class="table-responsive-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Project Name</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Owner</th>
                                <th>Team Size</th>
                                <th>Department</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($displayProjects as $p): ?>
                            <tr>
                                <td><span class="ref-code"><?php echo htmlspecialchars($p['reference_code'] ?? 'PRJ-' . $p['id']); ?></span></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($p['project_name']); ?></strong>
                                    <?php if (!empty($p['description'])): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars(mb_strlen($p['description']) > 60 ? mb_substr($p['description'], 0, 60) . '…' : $p['description']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo priorityBadge($p['priority']); ?></td>
                                <td><?php echo statusBadge($p['status']); ?></td>
                                <td><?php echo htmlspecialchars($p['owner_name'] ?? $p['owner_username']); ?></td>
                                <td><?php echo (int)$p['team_members']; ?></td>
                                <td><?php echo htmlspecialchars($p['department'] ?? '—'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-footer">
            <a href="/second-page.php" title="Go to Project Creation" class="btn btn-primary">
                + Add New Project
            </a>
        </div>

    </div>
</main>
</body>
</html>

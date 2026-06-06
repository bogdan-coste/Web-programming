<?php
/**
 * Admin Panel - Database-driven project monitoring.
 * Requires admin role. Supports edit and delete of projects.
 * Contains: SQL Injection in search, CSRF weakness, Path Traversal in view.
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireRole('admin');

$user  = getCurrentUser();
$pdo   = getDatabase();
$error = '';
$message = '';

// ---- Handle POST actions (edit / delete) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // CSRF validation (skipped in vulnerable mode)
    validateCsrf();

    if ($_POST['action'] === 'delete_project' && !empty($_POST['project_id'])) {
        $projectId = (int)$_POST['project_id'];
        $proj = $pdo->prepare("SELECT project_name FROM projects WHERE id = ?");
        $proj->execute([$projectId]);
        $projectName = $proj->fetchColumn();

        if ($projectName) {
            $pdo->prepare("DELETE FROM projects WHERE id = ?")->execute([$projectId]);
            logActivity('delete_project', "Admin deleted project '$projectName' (ID: $projectId)");
            $message = "Project '$projectName' has been deleted.";
        } else {
            $error = 'Project not found.';
        }
    }

    elseif ($_POST['action'] === 'edit_project' && !empty($_POST['project_id'])) {
        $projectId    = (int)$_POST['project_id'];
        $projectName  = trim($_POST['project_name'] ?? '');
        $description  = trim($_POST['description'] ?? '');
        $priority     = in_array($_POST['priority'] ?? '', ['low', 'med', 'high']) ? $_POST['priority'] : 'med';
        $status       = in_array($_POST['status'] ?? '', ['activ', 'inactiv', 'in_lucru']) ? $_POST['status'] : 'activ';
        $department   = trim($_POST['department'] ?? '');
        $teamMembers  = (int)($_POST['team_members'] ?? 1);
        $version      = (int)($_POST['version'] ?? 1);
        $refCode      = trim($_POST['reference_code'] ?? '');

        if (empty($projectName)) {
            $error = 'Project name is required.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE projects SET 
                        project_name = ?, description = ?, priority = ?, status = ?,
                        department = ?, team_members = ?, version = ?, reference_code = ?
                    WHERE id = ?
                ");
                $stmt->execute([$projectName, $description, $priority, $status, $department, $teamMembers, $version, $refCode, $projectId]);
                logActivity('edit_project', "Admin edited project '$projectName' (ID: $projectId)");
                $message = "Project '$projectName' has been updated.";
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// ---- Fetch all projects ----
// VULNERABLE: SQLi in search
$search = $_GET['search'] ?? '';
if (!empty($search)) {
    if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
        // DELIBERATELY VULNERABLE
        $sql = "SELECT p.*, u.full_name AS owner_name, u.username AS owner_username, u.email AS owner_email
                FROM projects p
                JOIN users u ON p.user_id = u.id
                WHERE p.project_name LIKE '%$search%'
                ORDER BY p.status ASC, p.priority DESC, p.created_at DESC";
        $projects = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // SECURE
        $stmt = $pdo->prepare("
            SELECT p.*, u.full_name AS owner_name, u.username AS owner_username, u.email AS owner_email
            FROM projects p
            JOIN users u ON p.user_id = u.id
            WHERE p.project_name LIKE ?
            ORDER BY p.status ASC, p.priority DESC, p.created_at DESC
        ");
        $stmt->execute(['%' . $search . '%']);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    $stmt = $pdo->query("
        SELECT p.*, u.full_name AS owner_name, u.username AS owner_username, u.email AS owner_email
        FROM projects p
        JOIN users u ON p.user_id = u.id
        ORDER BY p.status ASC, p.priority DESC, p.created_at DESC
    ");
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Group by status
$grouped = [
    'activ'    => [],
    'in_lucru' => [],
    'inactiv'  => [],
];
foreach ($projects as $p) {
    $grouped[$p['status']][] = $p;
}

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

$pageTitle = 'Admin Panel - Project Monitoring';
require_once __DIR__ . '/includes/header.php';
?>

<main class="animatie-intrare">
    <h1>Mentoring Panel</h1>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Search Bar -->
    <div style="max-width: 600px; margin: 0 auto 24px;">
        <form method="get" action="/admin.php" style="display: flex; gap: 8px;">
            <input type="text" name="search" placeholder="Search projects..."
                   value="<?php echo htmlspecialchars($search); ?>"
                   style="flex: 1; padding: 10px 16px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">🔍 Search</button>
            <?php if (!empty($search)): ?>
                <a href="/admin.php" class="btn btn-muted" style="padding: 10px 16px;">Clear</a>
            <?php endif; ?>
        </form>
        <?php if (!empty($search)): ?>
            <p style="margin-top: 8px; color: var(--text-muted);">
                Search results for: <strong><?php echo htmlspecialchars($search); ?></strong>
                (<?php echo count($projects); ?> found)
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
            <p class="widget-value"><?php echo count($grouped['activ']); ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">In Progress</h3>
            <p class="widget-value"><?php echo count($grouped['in_lucru']); ?></p>
        </div>
        <div class="widget-card">
            <h3 class="widget-title">Inactive</h3>
            <p class="widget-value"><?php echo count($grouped['inactiv']); ?></p>
        </div>
    </div>

    <section class="dashboard-wrapper">
        <div class="dashboard-header">
            <h3>Project Activity Monitoring</h3>
        </div>

        <div class="dashboard-body">
            <aside class="dashboard-side-menu">
                <h4>Filter Status:</h4>
                <?php foreach (['activ' => 'Active', 'in_lucru' => 'In Progress', 'inactiv' => 'Inactive'] as $key => $label): ?>
                <label>
                    <input type="checkbox" class="status-filter" data-status="<?php echo $key; ?>" checked>
                    <?php echo $label; ?> (<?php echo count($grouped[$key]); ?>)
                </label><br>
                <?php endforeach; ?>
            </aside>

            <div class="dashboard-main-content">
                <?php if (empty($projects)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🔍</div>
                        <h3>No projects to monitor</h3>
                        <p>When users create projects, they will appear here.</p>
                    </div>
                <?php else: ?>
                <ul class="lista-principala" id="project-list">
                    <?php foreach ($projects as $p): 
                        $statusClass = match($p['status']) {
                            'activ'    => 'status-active',
                            'in_lucru' => 'status-progress',
                            'inactiv'  => 'status-inactive',
                            default    => '',
                        };
                    ?>
                    <li class="proiect-item <?php echo $statusClass; ?>" data-status="<?php echo htmlspecialchars($p['status']); ?>">
                        <span class="toggle-titlu" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                            <span>
                                <?php echo htmlspecialchars($p['reference_code'] ?? 'PRJ-' . $p['id']); ?> — 
                                <?php echo htmlspecialchars($p['project_name']); ?>
                                <?php echo statusBadge($p['status']); ?>
                                <?php echo priorityBadge($p['priority']); ?>
                            </span>
                            <span class="admin-actions">
                                <button type="button" class="btn btn-sm btn-primary admin-edit-btn"
                                        data-id="<?php echo (int)$p['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($p['project_name']); ?>"
                                        data-desc="<?php echo htmlspecialchars($p['description'] ?? ''); ?>"
                                        data-priority="<?php echo htmlspecialchars($p['priority']); ?>"
                                        data-status="<?php echo htmlspecialchars($p['status']); ?>"
                                        data-dept="<?php echo htmlspecialchars($p['department'] ?? ''); ?>"
                                        data-team="<?php echo (int)$p['team_members']; ?>"
                                        data-version="<?php echo (int)$p['version']; ?>"
                                        data-ref="<?php echo htmlspecialchars($p['reference_code'] ?? ''); ?>"
                                        title="Edit project">✏️ Edit</button>
                                <form method="post" action="/admin.php" style="display:inline; margin:0;"
                                      onsubmit="return confirm('Delete project \'<?php echo htmlspecialchars(addslashes($p['project_name'])); ?>\'? This cannot be undone.');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_project">
                                    <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete project">🗑️ Delete</button>
                                </form>
                            </span>
                        </span>
                        <ul class="sublista">
                            <li><strong>Owner:</strong> <?php echo htmlspecialchars($p['owner_name'] ?? $p['owner_username']); ?> (<?php echo htmlspecialchars($p['owner_email']); ?>)</li>
                            <li><strong>Department:</strong> <?php echo htmlspecialchars($p['department'] ?? 'N/A'); ?></li>
                            <li><strong>Team Size:</strong> <?php echo (int)$p['team_members']; ?></li>
                            <li><strong>Version:</strong> <?php echo (int)$p['version']; ?></li>
                            <?php if (!empty($p['description'])): ?>
                            <li><strong>Description:</strong> <?php echo htmlspecialchars($p['description']); ?></li>
                            <?php endif; ?>
                            <li><strong>Created:</strong> <?php echo htmlspecialchars($p['created_at']); ?></li>
                            <li><strong>Updated:</strong> <?php echo htmlspecialchars($p['updated_at']); ?></li>
                        </ul>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<!-- Edit Project Modal -->
<div id="edit-modal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ Edit Project</h3>
            <button type="button" class="modal-close" id="modal-close">&times;</button>
        </div>
        <form method="post" action="/admin.php" id="edit-form">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="edit_project">
            <input type="hidden" name="project_id" id="edit-id">

            <div class="form-group">
                <label for="edit-name">Project Name:</label>
                <input type="text" id="edit-name" name="project_name" required>
            </div>

            <div class="form-group">
                <label for="edit-desc">Description:</label>
                <textarea id="edit-desc" name="description" rows="3"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit-priority">Priority:</label>
                    <select id="edit-priority" name="priority">
                        <option value="high">High</option>
                        <option value="med">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit-status">Status:</label>
                    <select id="edit-status" name="status">
                        <option value="activ">Active</option>
                        <option value="in_lucru">In Progress</option>
                        <option value="inactiv">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit-dept">Department:</label>
                    <input type="text" id="edit-dept" name="department">
                </div>
                <div class="form-group">
                    <label for="edit-ref">Reference Code:</label>
                    <input type="text" id="edit-ref" name="reference_code">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit-team">Team Size:</label>
                    <input type="number" id="edit-team" name="team_members" min="1" max="100">
                </div>
                <div class="form-group">
                    <label for="edit-version">Version:</label>
                    <input type="number" id="edit-version" name="version" min="1" max="100">
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-muted" id="modal-cancel">Cancel</button>
                <button type="submit" class="btn btn-success">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const butoaneToggle = document.querySelectorAll(".toggle-titlu");
        butoaneToggle.forEach(function (buton) {
            buton.addEventListener("click", function (e) {
                if (e.target.closest('.admin-actions') || e.target.closest('button') || e.target.closest('form')) {
                    return;
                }
                const parinte = this.closest('.proiect-item');
                if (parinte) parinte.classList.toggle("deschis");
            });
        });

        const filterBoxes = document.querySelectorAll(".status-filter");
        filterBoxes.forEach(function (cb) {
            cb.addEventListener("change", function () {
                const status = this.dataset.status;
                const items = document.querySelectorAll(
                    '.proiect-item[data-status="' + status + '"]'
                );
                items.forEach(function (item) {
                    item.style.display = cb.checked ? "" : "none";
                });
            });
        });

        const modal = document.getElementById('edit-modal');
        const modalClose = document.getElementById('modal-close');
        const modalCancel = document.getElementById('modal-cancel');

        function openModal(data) {
            document.getElementById('edit-id').value = data.id;
            document.getElementById('edit-name').value = data.name;
            document.getElementById('edit-desc').value = data.desc;
            document.getElementById('edit-priority').value = data.priority;
            document.getElementById('edit-status').value = data.status;
            document.getElementById('edit-dept').value = data.dept;
            document.getElementById('edit-team').value = data.team;
            document.getElementById('edit-version').value = data.version;
            document.getElementById('edit-ref').value = data.ref;
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        modalClose.addEventListener('click', closeModal);
        modalCancel.addEventListener('click', closeModal);
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeModal();
        });

        document.querySelectorAll('.admin-edit-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                openModal({
                    id:       this.dataset.id,
                    name:     this.dataset.name,
                    desc:     this.dataset.desc,
                    priority: this.dataset.priority,
                    status:   this.dataset.status,
                    dept:     this.dataset.dept,
                    team:     this.dataset.team,
                    version:  this.dataset.version,
                    ref:      this.dataset.ref,
                });
            });
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });
    });
</script>

</body>
</html>

<?php
/**
 * Add New Project Page
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user    = getCurrentUser();
$error   = '';
$message = '';

$formDefaults = [
    'project_name'  => 'Unnamed Project',
    'ref_code'      => 'PRJ-' . date('Y'),
    'version'       => 1,
    'priority'      => 'med',
    'team_members'  => 1,
    'description'   => 'Enter technical description of the project here',
    'department'    => 'it',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $projectName  = trim($_POST['project_name'] ?? '');
    $refCode      = trim($_POST['ref_code'] ?? '');
    $version      = (int)($_POST['version'] ?? 1);
    $priority     = in_array($_POST['priority'] ?? '', ['low', 'med', 'high']) ? $_POST['priority'] : 'med';
    $teamMembers  = (int)($_POST['team_members'] ?? 1);
    $description  = trim($_POST['description'] ?? '');
    $dept         = trim($_POST['dept'] ?? '');

    if (empty($projectName)) {
        $error = 'Project name is required.';
    } else {
        try {
            $pdo = getDatabase();
            $stmt = $pdo->prepare("
                INSERT INTO projects (user_id, project_name, description, priority, status, reference_code, version, team_members, department)
                VALUES (?, ?, ?, ?, 'activ', ?, ?, ?, ?)
            ");
            $stmt->execute([$user['id'], $projectName, $description, $priority, $refCode, $version, $teamMembers, $dept]);

            logActivity('add_project', "Added project '$projectName'");

            header('Location: /success.php?project=' . urlencode($projectName));
            exit;
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Add New Project - Project Manager';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header>
        <h1>Add New Project to Management System</h1>
        <p>
            Use the form below to register a <span>new activity</span>.
            Please fill in all <strong>required fields</strong>.
        </p>
    </header>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form action="/second-page.php" method="post" name="formular_proiect" class="animatie-intrare">

        <fieldset class="form-section">
            <legend><strong>General Information</strong></legend>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="project_name">Project Name:</label>
                    <input type="text" id="project_name" name="project_name" maxlength="50"
                           value="<?php echo htmlspecialchars($formDefaults['project_name']); ?>">
                </div>
            </div>

            <div class="form-row multi-col">
                <div class="form-group">
                    <label for="ref_code">Reference Code:</label>
                    <input type="text" id="ref_code" name="ref_code" readonly value="<?php echo htmlspecialchars($formDefaults['ref_code']); ?>">
                </div>

                <div class="form-group">
                    <label for="version">Version:</label>
                    <input type="number" id="version" name="version" value="<?php echo (int)$formDefaults['version']; ?>" min="1" max="10">
                </div>
            </div>

            <div class="form-row multi-col">
                <div class="form-group">
                    <label for="priority">Priority Level:</label>
                    <select id="priority" name="priority" title="Select urgency">
                        <option value="low"   <?php echo $formDefaults['priority'] === 'low'  ? 'selected' : ''; ?>>Low Priority</option>
                        <option value="med"   <?php echo $formDefaults['priority'] === 'med'  ? 'selected' : ''; ?>>Medium Priority</option>
                        <option value="high"  <?php echo $formDefaults['priority'] === 'high' ? 'selected' : ''; ?>>High Priority</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="team_members">Number of team members:</label>
                    <input type="number" id="team_members" name="team_members" value="<?php echo (int)$formDefaults['team_members']; ?>" min="1" max="5">
                </div>
            </div>
        </fieldset>

        <fieldset class="form-section">
            <legend><strong>Technical Specifications</strong></legend>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description" rows="5"><?php echo htmlspecialchars($formDefaults['description']); ?></textarea>
                </div>
            </div>

            <div class="form-row three-col">
                <div class="form-group">
                    <strong>Project Type:</strong><br>
                    <label><input type="radio" name="type" value="int" checked> Internal Development</label><br>
                    <label><input type="radio" name="type" value="ext"> Client-Facing</label>
                </div>

                <div class="form-group">
                    <strong>Resources:</strong><br>
                    <label><input type="checkbox" name="res1" value="cs" disabled> Cloud Server</label><br>
                    <label><input type="checkbox" name="res2" value="eb"> Extra Budget</label><br>
                    <label><input type="checkbox" name="res3" value="cf"> Contingency Fund</label>
                </div>

                <div class="form-group">
                    <label for="dept"><strong>Assign Department:</strong></label><br>
                    <select id="dept" name="dept" multiple size="3" style="width: 100%;">
                        <option value="it"    <?php echo $formDefaults['department'] === 'it'    ? 'selected' : ''; ?>>IT Department</option>
                        <option value="hr"    <?php echo $formDefaults['department'] === 'hr'    ? 'selected' : ''; ?>>Human Resources</option>
                        <option value="mkt"   <?php echo $formDefaults['department'] === 'mkt'   ? 'selected' : ''; ?>>Marketing</option>
                        <option value="sales" <?php echo $formDefaults['department'] === 'sales' ? 'selected' : ''; ?>>Sales Team</option>
                    </select>
                </div>
            </div>
        </fieldset>

        <fieldset class="form-section" style="border: none; padding: 0;">
            <div class="form-group">
                <strong>Submission Guidelines:</strong>
                <ol>
                    <li>Verify all data strings.</li>
                    <li>
                        Check resource availability:
                        <ul>
                            <li>Hardware allocation</li>
                            <li>Software licenses</li>
                        </ul>
                    </li>
                </ol>
            </div>

            <div class="form-actions">
                <input type="submit" value="Save Project Data">
                <input type="reset" value="Clear Form">
            </div>
        </fieldset>

    </form>

    <footer>
        <br>
        <img src="logo.png" alt="Company Logo" width="120" height="60">
        <br><br>
        <a href="/first-page.php" title="Back to Main Dashboard">Return to Dashboard</a>
    </footer>
</main>
</body>
</html>

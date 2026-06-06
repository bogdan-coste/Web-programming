<?php
require_once __DIR__ . '/includes/session.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
autoLoginFromCookie();
requireAuth();
$projectName = htmlspecialchars($_GET['project'] ?? 'the project');
$pageTitle = 'Success - Project Saved';
require_once __DIR__ . '/includes/header.php';
?>
<main>
    <div class="result-container">
        <div class="result-card alert alert-success" style="text-align: left;">
            <h2 style="color:#065f46; margin-top: 0;">✅ Project Saved Successfully!</h2>
            <p>The project <strong><?php echo $projectName; ?></strong> has been <strong>validated</strong> and added to the database.</p>
            <div class="result-actions">
                <a href="/first-page.php" class="btn btn-primary">Go back to Dashboard</a>
                <a href="/second-page.php" class="btn btn-success">Add another project</a>
            </div>
        </div>
        <p class="text-muted" style="margin-top: 24px; text-align: center;"><small>System timestamp: <?php echo date('Y-m-d'); ?></small></p>
    </div>
</main>
</body>
</html>

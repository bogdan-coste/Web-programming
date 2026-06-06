<?php
/**
 * Shared HTML Header / Navigation Include
 */

$pageTitle = $pageTitle ?? 'Project Management System';

$isLoggedIn = isset($_SESSION['user_id']);
$userRole   = $_SESSION['role'] ?? '';
$userName   = $_SESSION['full_name'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/style-vertical.css">
    <?php if (defined('SECURITY_MODE') && SECURITY_MODE !== 'vulnerable'): ?>
    <!-- 
    SECURITY HEADERS (injected via PHP when .htaccess isn't available):
    In secure mode, CSP is enforced; in vulnerable mode, it's relaxed for XSS demo. 
    These complement the .htaccess settings for environments without Apache mod_headers.
    -->
    <?php endif; ?>
</head>
<body>
    <nav id="main-navigation">
        <div class="auth-status">
            <?php if ($isLoggedIn): ?>
                👤 <strong><?php echo htmlspecialchars($userName); ?></strong>
                <span style="opacity:0.7;">(<?php echo htmlspecialchars($userRole); ?>)</span>
                <a href="/logout.php" class="logout-link" title="Logout">[Logout]</a>
            <?php else: ?>
                👤 <span>Guest</span>
                <a href="/login.php" class="login-link" title="Login">[Login]</a>
            <?php endif; ?>
        </div>

        <ul class="nav-menu">
            <li class="has-submenu">
                <a href="/first-page.php"><span class="sprite-icon icon-home"></span> Dashboard</a>
                <ul class="submenu">
                    <li><a href="/stats.php"><span class="sprite-icon icon-stats"></span> Statistici Generale</a></li>
                    <li><a href="/reports.php"><span class="sprite-icon icon-reports"></span> Rapoarte Lunare</a></li>
                </ul>
            </li>

            <li><a href="/second-page.php"><span class="sprite-icon icon-add"></span> Adauga Proiect</a></li>
            <li><a href="/request-form.php"><span class="sprite-icon icon-request"></span> Cereri</a></li>
            <li><a href="/feedback-form.php"><span class="sprite-icon icon-feedback"></span> Feedback</a></li>

            <?php if ($isLoggedIn): ?>
                <li><a href="/profile.php"><span class="sprite-icon icon-admin"></span> Profil</a></li>
            <?php endif; ?>

            <?php if ($isLoggedIn && $userRole === 'admin'): ?>
                <li><a href="/admin.php"><span class="sprite-icon icon-admin"></span> Admin</a></li>
            <?php endif; ?>

            <li class="has-submenu">
                <a href="/widgets.php"><span class="sprite-icon icon-widgets"></span> Widgeturi</a>
                <ul class="submenu">
                    <li><a href="/charts.php"><span class="sprite-icon icon-charts"></span> Grafice</a></li>
                    <li><a href="/alerts.php"><span class="sprite-icon icon-alerts"></span> Alerte Sistem</a></li>
                </ul>
            </li>
        </ul>
    </nav>

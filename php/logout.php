<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['username'])) {
    logActivity('logout', "User '{$_SESSION['username']}' logged out.");
}

logoutUser();

header('Location: /login.php?message=logged_out');
exit;

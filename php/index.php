<?php
require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
autoLoginFromCookie();
requireAuth();

$user = getCurrentUser();
$pageTitle = 'Project Management System';
require_once __DIR__ . '/includes/header.php';
header('Location: /first-page.php');
exit;

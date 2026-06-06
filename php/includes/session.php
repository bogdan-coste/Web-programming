<?php
/**
 * Session Management (SQLite version)
 * Handles login, logout, session verification, and CSRF protection.
 */
require_once __DIR__ . '/../config/database.php';

// --- Session path: always use project-local temp/ to avoid XAMPP permission conflicts ---
// XAMPP's /opt/lampp/temp/ may have session files owned by 'daemon' (Apache),
// which the PHP CLI server (running as your user) cannot read/write.
$localPath = __DIR__ . '/../temp';
if (!is_dir($localPath)) {
    mkdir($localPath, 0700, true);
}
session_save_path($localPath);

/**
 * Initialize a user session after successful login.
 */
function loginUser(array $user, bool $remember = false): void {
    session_regenerate_id(true);

    $_SESSION['user_id']       = $user['id'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['full_name']     = $user['full_name'] ?? $user['username'];
    $_SESSION['logged_in_at']  = time();
    $_SESSION['ip_address']    = $_SERVER['REMOTE_ADDR'] ?? '';

    if ($remember) {
        setRememberMeCookie($user['id']);
    }

    // Generate CSRF token if not already set
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Get the redirect URL stored before login, then clear it.
 */
function getPostLoginRedirect(): string {
    $redirect = $_SESSION['post_login_redirect'] ?? '/first-page.php';
    unset($_SESSION['post_login_redirect']);
    return $redirect;
}

/**
 * Log the current user out.
 */
function logoutUser(): void {
    if (isset($_COOKIE['remember_token'])) {
        clearRememberMeToken($_COOKIE['remember_token']);
    }

    setcookie('remember_token', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Check if a user is currently authenticated.
 */
function isAuthenticated(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Require authentication. Redirects to login if not authenticated.
 */
function requireAuth(): void {
    if (!isAuthenticated()) {
        $_SESSION['post_login_redirect'] = $_SERVER['REQUEST_URI'];
        header('Location: /login.php');
        exit;
    }
}

/**
 * Require a specific role.
 */
function requireRole($roles): void {
    requireAuth();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($_SESSION['role'], $allowed, true)) {
        http_response_code(403);
        echo '<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>';
        exit;
    }
}

/**
 * Get the currently authenticated user's data.
 */
function getCurrentUser(): ?array {
    if (!isAuthenticated()) {
        return null;
    }

    try {
        $pdo = getDatabase();
        $uid = (int)$_SESSION['user_id'];
        $stmt = $pdo->prepare("SELECT id, username, email, full_name, role, profile_picture, bio, department, phone, created_at FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        $user = $stmt->fetch();
        return $user ?: null;
    } catch (Exception $e) {
        return null;
    }
}

// --- CSRF Protection ---

/**
 * Get or generate the CSRF token for the current session.
 */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field for forms.
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCsrfToken()) . '">';
}

/**
 * Validate a submitted CSRF token.
 * In 'vulnerable' mode, validation is skipped (for CSRF demo).
 */
function validateCsrf(): void {
    // VULNERABLE MODE: Skip CSRF validation
    if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
        return;
    }

    $token = $_POST['csrf_token'] ?? '';

    if (empty($_SESSION['csrf_token']) || empty($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        echo '<h1>403 Forbidden</h1><p>CSRF token validation failed. This request was blocked.</p>';
        exit;
    }
}

// --- Remember Me (Persistent Cookie) ---

function setRememberMeCookie(int $userId): void {
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = date('Y-m-d H:i:s', time() + 30 * 24 * 3600);

    try {
        $pdo = getDatabase();
        $stmt = $pdo->prepare("INSERT INTO remember_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $tokenHash, $expiresAt]);

        setcookie('remember_token', $token, [
            'expires'  => time() + 30 * 24 * 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    } catch (Exception $e) {
        // Silently fail
    }
}

function clearRememberMeToken(string $token): void {
    $tokenHash = hash('sha256', $token);
    try {
        $pdo = getDatabase();
        $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE token_hash = ?");
        $stmt->execute([$tokenHash]);
    } catch (Exception $e) {
        // Silently fail
    }
}

function autoLoginFromCookie(): bool {
    if (isAuthenticated() || !isset($_COOKIE['remember_token'])) {
        return false;
    }

    $token = $_COOKIE['remember_token'];
    $tokenHash = hash('sha256', $token);

    try {
        $pdo = getDatabase();
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.role, u.full_name
            FROM remember_tokens rt
            JOIN users u ON rt.user_id = u.id
            WHERE rt.token_hash = ? AND rt.expires_at > datetime('now')
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();

        if ($row) {
            session_regenerate_id(true);
            $_SESSION['user_id']       = $row['id'];
            $_SESSION['username']      = $row['username'];
            $_SESSION['role']          = $row['role'];
            $_SESSION['full_name']     = $row['full_name'] ?? $row['username'];
            $_SESSION['logged_in_at']  = time();
            $_SESSION['ip_address']    = $_SERVER['REMOTE_ADDR'] ?? '';

            $pdo->prepare("DELETE FROM remember_tokens WHERE token_hash = ?")->execute([$tokenHash]);
            setRememberMeCookie($row['id']);

            return true;
        }

        setcookie('remember_token', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    } catch (Exception $e) {
        // Silently fail
    }

    return false;
}

/**
 * Log an activity to the activity_log table.
 */
function logActivity(string $action, ?string $details = null): void {
    try {
        $pdo = getDatabase();
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $uid = $_SESSION['user_id'] ?? null;
        $ip  = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt->execute([$uid, $action, $details, $ip]);
    } catch (Exception $e) {
        // Silently fail - logging is non-critical
    }
}

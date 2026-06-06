<?php
/**
 * Login Page
 * Features: username/password authentication, CAPTCHA, "Remember Me".
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

autoLoginFromCookie();

// If already authenticated, redirect to dashboard
if (isAuthenticated()) {
    header('Location: /first-page.php');
    exit;
}

// --- CAPTCHA Generation ---
if (!isset($_SESSION['captcha_num1'])) {
    $_SESSION['captcha_num1'] = rand(1, 9);
    $_SESSION['captcha_num2'] = rand(1, 9);
}

$captchaQuestion = $_SESSION['captcha_num1'] . ' + ' . $_SESSION['captcha_num2'] . ' = ?';

// --- Login Processing ---
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $captchaAnswer = trim($_POST['captcha'] ?? '');
    $remember = isset($_POST['remember']);

    // CAPTCHA validation – skip only when vulnerable mode is ON
    $captchaValid = false;
    if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
        // Bypass CAPTCHA: force validation success
        $captchaValid = true;
    } else {
        $correctAnswer = $_SESSION['captcha_num1'] + $_SESSION['captcha_num2'];
        if ((string)$captchaAnswer === (string)$correctAnswer) {
            $captchaValid = true;
        } else {
            $error = 'CAPTCHA incorrect. Please try again.';
            $_SESSION['captcha_num1'] = rand(1, 9);
            $_SESSION['captcha_num2'] = rand(1, 9);
        }
    }

    if ($captchaValid) {
        try {
            $pdo = getDatabase();

            if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
                // DELIBERATELY VULNERABLE: Raw string interpolation
                $sql = "SELECT id, username, password_hash, role, full_name, email FROM users WHERE username = '$username' LIMIT 1";
                $result = $pdo->query($sql);
                $user = $result ? $result->fetch() : null;

                // Skip password verification for demo (immediate login)
                if ($user) {
                    loginUser($user, $remember);
                    logActivity('login', "User '$username' logged in via SQLi (vulnerable mode)");
                    header('Location: /first-page.php');
                    exit;
                }
            } else {
                // SECURE: Prepared statement
                $stmt = $pdo->prepare("SELECT id, username, password_hash, role, full_name, email FROM users WHERE username = ? LIMIT 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
            }

            // Normal password verification (for secure mode or if vulnerable mode found no user)
            if ($user && password_verify($password, $user['password_hash'])) {
                loginUser($user, $remember);
                logActivity('login', "User '$username' logged in" . ($remember ? ' (remember-me)' : ''));
                $redirect = getPostLoginRedirect();
                header('Location: ' . $redirect);
                exit;
            } else {
                $error = 'Invalid username or password.';
                $_SESSION['captcha_num1'] = rand(1, 9);
                $_SESSION['captcha_num2'] = rand(1, 9);
            }
        } catch (Exception $e) {
            $error = 'A server error occurred. Please try again later.';
            // Debug: log the actual error
            error_log('LOGIN ERROR: ' . $e->getMessage());
            error_log('LOGIN TRACE: ' . $e->getTraceAsString());
        }
    }

    $captchaQuestion = $_SESSION['captcha_num1'] . ' + ' . $_SESSION['captcha_num2'] . ' = ?';
}

$pageTitle = 'Login - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <div class="login-container">
        <h2>🔐 Autentificare</h2>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="/login.php">
            <div class="login-form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required
                       placeholder="Enter your username"
                       value="<?php echo htmlspecialchars($username ?? ''); ?>">
            </div>

            <div class="login-form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required
                       placeholder="Enter your password">
            </div>

            <div class="login-form-group">
                <label for="captcha">
                    CAPTCHA: <?php echo $captchaQuestion; ?>
                </label>
                <div class="captcha-row">
                    <input type="text" id="captcha" name="captcha" required
                           placeholder="Answer"
                           autocomplete="off">
                    <span class="captcha-hint">Enter the sum of the two numbers</span>
                </div>
            </div>

            <div class="remember-row">
                <label>
                    <input type="checkbox" name="remember" value="1">
                    Remember me (persistent cookie - 30 days)
                </label>
            </div>

            <div class="text-center">
                <button type="submit" class="btn-primary" style="width:100%; padding:14px; font-size:1.05rem;">
                    Login
                </button>
            </div>
        </form>

        <div class="demo-accounts">
            <p><strong>Demo accounts:</strong></p>
            <table>
                <tr><td>👑 admin</td><td>/ admin123</td>
            </tr>
            <tr><td>👨‍🏫 teacher1</td><td>/ teacher123</td>
            </tr>
            <tr><td>🎓 student1</td><td>/ student123</td>
            </tr>
        </table>
        </div>
    </div>
</main>

</body>
</html>

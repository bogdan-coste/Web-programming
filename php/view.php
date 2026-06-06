<?php
/**
 * File Viewer (DELIBERATELY VULNERABLE in vulnerable mode)
 * Path Traversal vulnerability demo.
 */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$file = $_GET['file'] ?? '';
$content = '';
$error = '';

if (!empty($file)) {
    if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
        // DELIBERATELY VULNERABLE: No path sanitization
        $fullPath = __DIR__ . '/' . $file;
        if (file_exists($fullPath)) {
            $content = file_get_contents($fullPath);
        } else {
            $error = "File not found: " . htmlspecialchars($file);
        }
    } else {
        // SECURE: Path canonicalization with whitelist
        $baseDir = realpath(__DIR__ . '/uploads');
        $requestedPath = realpath($baseDir . '/' . basename($file));

        if ($requestedPath === false || !str_starts_with($requestedPath, $baseDir)) {
            $error = 'Access denied. Path traversal detected.';
            logActivity('path_traversal_blocked', "Blocked attempt to access: $file");
        } elseif (file_exists($requestedPath)) {
            $content = file_get_contents($requestedPath);
        } else {
            $error = "File not found.";
        }
    }
}

$pageTitle = 'File Viewer';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <h1>📄 File Viewer</h1>

    <form method="get" action="/view.php" style="margin-bottom: 24px; display: flex; gap: 8px; max-width: 600px;">
        <input type="text" name="file" placeholder="Enter file path (e.g., uploads/doc.pdf)"
               value="<?php echo htmlspecialchars($file); ?>"
               style="flex: 1; padding: 10px 16px; border: 1px solid var(--border); border-radius: 8px;">
        <button type="submit" class="btn btn-primary">View File</button>
    </form>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($content): ?>
        <div style="background: var(--surface); padding: 24px; border-radius: 8px; border: 1px solid var(--border);">
            <h3 style="margin-top: 0;">File Content:</h3>
            <pre style="white-space: pre-wrap; word-break: break-all; font-family: monospace; font-size: 0.85rem; background: var(--bg); padding: 16px; border-radius: 8px; max-height: 600px; overflow-y: auto;"><?php echo htmlspecialchars($content); ?></pre>
        </div>
    <?php endif; ?>

    <div style="margin-top: 24px; padding: 16px; background: var(--surface); border-radius: 8px; border: 1px solid var(--border); color: var(--text-muted); font-size: 0.9rem;">
        <strong>📁 Available files in uploads/:</strong>
        <ul style="margin-top: 8px;">
            <?php
            $uploadDir = __DIR__ . '/uploads/';
            if (is_dir($uploadDir)) {
                $files = array_diff(scandir($uploadDir), ['.', '..']);
                foreach ($files as $f) {
                    echo '<li><code>/uploads/' . htmlspecialchars($f) . '</code></li>';
                }
                if (empty($files)) {
                    echo '<li>No files uploaded yet.</li>';
                }
            }
            ?>
        </ul>
    </div>
</main>

</body>
</html>

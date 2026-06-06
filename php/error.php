<?php
/**
 * Error Page Handler
 */
$code = (int)($_GET['code'] ?? 500);
$messages = [
    403 => ['Forbidden', 'You do not have permission to access this resource.'],
    404 => ['Not Found', 'The requested page was not found.'],
    500 => ['Internal Server Error', 'Something went wrong on the server.'],
];
$msg = $messages[$code] ?? $messages[500];
http_response_code($code);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo $code; ?> - <?php echo htmlspecialchars($msg[0]); ?></title>
    <link rel="stylesheet" href="/style-vertical.css">
</head>
<body>
    <main>
        <div class="result-container">
            <div class="result-card alert alert-error" style="text-align: center;">
                <h2 style="color: var(--danger); margin-top: 0;"><?php echo $code; ?> — <?php echo htmlspecialchars($msg[0]); ?></h2>
                <p><?php echo htmlspecialchars($msg[1]); ?></p>
                <a href="/first-page.php" class="btn btn-primary" style="margin-top: 16px;">Return to Dashboard</a>
            </div>
        </div>
    </main>
</body>
</html>

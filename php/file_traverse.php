<?php
$base_dir = __DIR__ . '/uploads/gallery/';
$safe_dir = realpath('/uploads/gallery/');
$safe_dir = realpath(__DIR__ . '/uploads/gallery/');
$file = isset($_GET['file']) ? $_GET['file'] : '';

if ($file) {
    	$file_path = $base_dir . $file;
    	$file_path_safe = $safe_dir . $file;
    if (file_exists($file_path) && is_readable($file_path)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $content_type = finfo_file($finfo, $file_path);
        finfo_close($finfo);

        header('Content-Type: ' . $content_type);
        header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
        header('Content-Length: ' . filesize($file_path));
        
        readfile($file_path);
        exit;
    } else {
        http_response_code(404);
        die('Error: File not found or inaccessible.');
    }
} else {
    ?>
    <!DOCTYPE html>
    <html>
    <head><title>File Viewer</title></head>
    <body>
        <h2>File Viewer Demo</h2>
        <p>Usage: <code>file_viewer.php?file=filename.jpg</code></p>
    </body>
    </html>
    <?php
}
?>

<?php
/**
 * Entry point for PHP's built-in dev server:
 *   php -S 0.0.0.0:5000 router.php
 *
 * Not needed on Apache — .htaccess handles routing there instead.
 * This just mimics the same behavior: /api/* goes to api/index.php,
 * everything else is served as a static file from public/.
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/' || $uri === '') {
    header('Location: /login.html');
    exit;
}

if (strpos($uri, '/api') === 0) {
    require __DIR__ . '/api/index.php';
    return true;
}

$file = __DIR__ . '/public' . $uri;
if (is_file($file)) {
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    $mimeTypes = [
        'html' => 'text/html', 'css' => 'text/css', 'js' => 'application/javascript',
        'json' => 'application/json', 'png' => 'image/png', 'jpg' => 'image/jpeg',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
    ];
    header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
    readfile($file);
    return true;
}

http_response_code(404);
echo "Not found";

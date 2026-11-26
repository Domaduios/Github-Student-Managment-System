<?php
$root = dirname(__DIR__);
require_once $root . '/backend/session_compat.php';
app_start_session();

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = basename($uri === '/' || $uri === '' ? 'index.php' : $uri);
if ($base === '' || $base === '/') {
    $base = 'index.php';
}

set_include_path(
    $root . DIRECTORY_SEPARATOR . 'Application' . PATH_SEPARATOR .
    $root . DIRECTORY_SEPARATOR . 'backend' . PATH_SEPARATOR .
    get_include_path()
);

$candidates = [
    $root . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . $base,
    $root . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . $base,
    $root . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR . $base,
];

foreach ($candidates as $file) {
    if (is_file($file)) {
        if (str_ends_with($file, '.css')) {
            header('Content-Type: text/css; charset=utf-8');
            readfile($file);
            exit;
        }
        chdir(dirname($file));
        require $file;
        exit;
    }
}

http_response_code(404);
echo '404 Not Found';

<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Default to home.php when visiting the root "/"
if ($uri === '/' || $uri === '') {
    require __DIR__ . '/../home.php';
    exit;
}

// Resolve requested PHP file inside stpeter-frontend
$file = realpath(__DIR__ . '/..' . $uri);
$baseDir = realpath(__DIR__ . '/..');

// Security check: ensure the file is inside stpeter-frontend and is a .php file
if ($file && strpos($file, $baseDir) === 0 && is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
    require $file;
    exit;
}

http_response_code(404);
echo "404 Not Found";

<?php

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);
ini_set('display_errors', '0');

if (session_status() === PHP_SESSION_NONE) {
    ob_start();
}

// Application constants used by helpers and forms
if (!defined('MAX_BENEFICIARIES')) {
    define('MAX_BENEFICIARIES', 3);
}
if (!defined('MAX_ID_FILE_SIZE')) {
    define('MAX_ID_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
}
if (!defined('ALLOWED_ID_TYPES')) {
    define('ALLOWED_ID_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
}
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', __DIR__ . '/uploads/ids/');
}

// Database connection constants
if (!defined('DB_HOST')) {
    $dbUrl = $_ENV['DATABASE_URL'] ?? $_SERVER['DATABASE_URL'] ?? getenv('DATABASE_URL') ?: null;

    if ($dbUrl && ($pu = parse_url($dbUrl)) && !empty($pu['host'])) {
        define('DB_HOST', $pu['host']);
        define('DB_PORT', $pu['port'] ?? 3306);
        define('DB_NAME', rawurldecode(ltrim($pu['path'] ?? '/defaultdb', '/')));
        define('DB_USER', rawurldecode($pu['user'] ?? 'avnadmin'));
        define('DB_PASS', rawurldecode($pu['pass'] ?? ''));
    } else {
        // Local XAMPP fallback
        define('DB_HOST', '127.0.0.1');
        define('DB_PORT', 3306);
        define('DB_NAME', 'db_stpeter');
        define('DB_USER', 'root');
        define('DB_PASS', '');
    }
}

<?php
/**
 * Database connection settings.
 * Defaults match a fresh XAMPP install (root user, no password).
 * Change these if your setup is different.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_stPeter');
define('DB_USER', 'root');
define('DB_PASS', '');

// Where uploaded ID photos are stored, relative to this file.
define('UPLOAD_DIR', __DIR__ . '/uploads/ids/');
define('UPLOAD_URL', 'uploads/ids/'); // used when building <img src="..."> paths

// Allowed image types for ID photo uploads.
define('ALLOWED_ID_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('MAX_ID_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Most beneficiaries one planholder may have.
define('MAX_BENEFICIARIES', 3);

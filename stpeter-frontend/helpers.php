<?php
require_once __DIR__ . '/config.php';

/**
 * Validate and move an uploaded ID photo into UPLOAD_DIR.
 * Returns the saved filename on success, or null if no file was sent.
 * Throws an Exception (with a user-facing message) on validation failure.
 */
function save_id_photo(array $file, string $prefix): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // nothing uploaded — caller decides if that's okay
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('There was a problem uploading the ' . $prefix . ' photo.');
    }
    if ($file['size'] > MAX_ID_FILE_SIZE) {
        throw new Exception('The ' . $prefix . ' photo is too large (5MB max).');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ALLOWED_ID_TYPES, true)) {
        throw new Exception('The ' . $prefix . ' photo must be a JPG, PNG, or WEBP image.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg',
    };
    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;

    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
        throw new Exception('Could not save the ' . $prefix . ' photo. Check folder permissions on uploads/ids/.');
    }

    return $filename;
}

function json_response(string $status, string $message, array $extra = []): void
{
    header('Content-Type: application/json');
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

/** Safe output for HTML. */
if (!function_exists('h')) {
    function h($v): string
    {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

/** Format a peso amount: 3000 -> ₱3,000 and 1870.5 -> ₱1,870.50 */
function peso($n): string
{
    $s = number_format((float)$n, 2);
    $s = preg_replace('/\.00$/', '', $s);
    return '₱' . $s;
}

/** Age in whole years from a Y-m-d birthday. */
function calc_age(string $birthday): int
{
    $b = DateTime::createFromFormat('Y-m-d', $birthday);
    if (!$b) {
        return 0;
    }
    return (int)$b->diff(new DateTime('today'))->y;
}

/** Relative path of a plan's picture (images/plans/<slug>.png|jpg|jpeg|webp), or null if none uploaded yet. */
function plan_image(string $slug): ?string
{
    foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
        $rel = 'images/plans/' . $slug . '.' . $ext;
        if (file_exists(__DIR__ . '/' . $rel)) {
            return $rel . '?v=' . filemtime(__DIR__ . '/' . $rel);
        }
    }
    return null;
}


/* ==========================================================================
   Staff (Admin / SA2) access. Admin and SA2 have the same access, except that
   only an Admin can manage staff accounts. Every staff page and every staff
   action calls one of these on the SERVER, so hiding a link is never the only
   protection.
   ========================================================================== */
function staff_logged_in(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return !empty($_SESSION['staff_id']);
}
function is_admin(): bool
{
    return staff_logged_in() && ($_SESSION['staff_role'] ?? '') === 'Admin';
}
function require_staff_page(): void
{
    if (!staff_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
function require_admin_page(): void
{
    require_staff_page();
    if (!is_admin()) {
        header('Location: profile.php');
        exit;
    }
}
function require_staff_json(): void
{
    if (!staff_logged_in()) {
        json_response('error', 'Please log in as staff to do this.');
    }
}
function require_admin_json(): void
{
    require_staff_json();
    if (!is_admin()) {
        json_response('error', 'Only an Admin can do this.');
    }
}

/** Turn a plan name into a safe file/URL name: "St. Anne" -> "st-anne". */
function slugify(string $name): string
{
    $s = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
    return $s !== '' ? $s : 'plan';
}

/** Delete every picture file stored for a plan slug. */
function remove_plan_images(string $slug): void
{
    foreach (['png', 'jpg', 'jpeg', 'webp'] as $e) {
        $f = __DIR__ . '/images/plans/' . $slug . '.' . $e;
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

/**
 * Validate and save a plan picture as images/plans/<slug>.<ext>, replacing any
 * earlier picture. Returns the file name, or null if nothing was uploaded.
 */
function save_plan_image(array $file, string $slug): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('There was a problem uploading the picture.');
    }
    if ($file['size'] > MAX_ID_FILE_SIZE) {
        throw new Exception('The picture is too large (5MB max).');
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) {
        throw new Exception('The picture must be a JPG, PNG, or WEBP image.');
    }
    $dir = __DIR__ . '/images/plans/';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    remove_plan_images($slug);
    if (!move_uploaded_file($file['tmp_name'], $dir . $slug . '.' . $map[$mime])) {
        throw new Exception('Could not save the picture. Check folder permissions on images/plans/.');
    }
    return $slug . '.' . $map[$mime];
}


/** For AJAX endpoints that only a logged-in planholder may use. */
function require_planholder_json(): int
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['planholder_id'])) {
        json_response('error', 'Please log in again to do this.');
    }
    return (int)$_SESSION['planholder_id'];
}

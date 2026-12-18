<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

require_staff_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$id     = (int)$_SESSION['staff_id'];
$name   = trim($_POST['full_name'] ?? '');
$email  = trim($_POST['email'] ?? '');
$mobile = trim($_POST['mobile_number'] ?? '');
$cur    = $_POST['current_password'] ?? '';
$new    = $_POST['new_password'] ?? '';
$new2   = $_POST['confirm_password'] ?? '';

if ($name === '' || $email === '') {
    json_response('error', 'Please enter your name and email.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response('error', 'Please enter a valid email address.');
}

try {
    $dup = $pdo->prepare('SELECT id FROM staffs WHERE email = ? AND id <> ?');
    $dup->execute([$email, $id]);
    $dupPh = $pdo->prepare('SELECT id FROM planholders WHERE email = ?');
    $dupPh->execute([$email]);
    if ($dup->fetch() || $dupPh->fetch()) {
        json_response('error', 'That email is already used by another account.');
    }

    $changePassword = ($cur !== '' || $new !== '' || $new2 !== '');
    $hash = null;
    if ($changePassword) {
        $row = $pdo->prepare('SELECT password_hash FROM staffs WHERE id = ?');
        $row->execute([$id]);
        $existing = $row->fetchColumn();
        if (!$existing || !password_verify($cur, $existing)) {
            json_response('error', 'Your current password is not correct.');
        }
        if (strlen($new) < 8) {
            json_response('error', 'The new password must be at least 8 characters.');
        }
        if ($new !== $new2) {
            json_response('error', 'The new passwords do not match.');
        }
        $hash = password_hash($new, PASSWORD_BCRYPT);
    }

    if ($hash) {
        $pdo->prepare('UPDATE staffs SET full_name = ?, email = ?, mobile_number = ?, password_hash = ? WHERE id = ?')
            ->execute([$name, $email, $mobile !== '' ? $mobile : null, $hash, $id]);
    } else {
        $pdo->prepare('UPDATE staffs SET full_name = ?, email = ?, mobile_number = ? WHERE id = ?')
            ->execute([$name, $email, $mobile !== '' ? $mobile : null, $id]);
    }
    $_SESSION['staff_name'] = $name;

    json_response('success', $hash ? 'Your details and password were saved.' : 'Your details were saved.');

} catch (Exception $e) {
    json_response('error', 'Something went wrong. Please try again.');
}

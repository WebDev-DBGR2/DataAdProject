<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    json_response('error', 'Please enter your email and password.');
}

// 1) Planholder?
$stmt = $pdo->prepare('SELECT id, first_name, last_name, password FROM planholders WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    unset($_SESSION['staff_id'], $_SESSION['staff_role'], $_SESSION['staff_name']);
    $_SESSION['planholder_id'] = $user['id'];
    $_SESSION['planholder_name'] = $user['first_name'] . ' ' . $user['last_name'];
    json_response('success', 'Welcome back!');
}

// 2) Staff (Admin or SA2)?
$stmt = $pdo->prepare(
    'SELECT s.id, s.role_id, r.role AS role_name, s.full_name, s.password_hash, s.is_active
     FROM staffs s
     JOIN roles r ON r.id = s.role_id
     WHERE s.email = ?'
);
$stmt->execute([$email]);
$staff = $stmt->fetch();

if ($staff && password_verify($password, $staff['password_hash'])) {
    if (!$staff['is_active']) {
        json_response('error', 'This staff account has been turned off. Please ask an Admin.');
    }
    session_regenerate_id(true);
    unset($_SESSION['planholder_id'], $_SESSION['planholder_name']);
    $_SESSION['staff_id'] = $staff['id'];
    $_SESSION['staff_role'] = $staff['role_name'];
    $_SESSION['staff_name'] = $staff['full_name'];
    json_response('success', 'Welcome back, ' . $staff['full_name'] . '!');
}

json_response('error', 'Incorrect email or password.');

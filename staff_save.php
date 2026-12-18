<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

require_admin_json();          // only an Admin can manage staff accounts
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'add') {
        $name   = trim($_POST['full_name'] ?? '');
        $roleId = filter_var($_POST['role_id'] ?? '', FILTER_VALIDATE_INT);
        $email  = trim($_POST['email'] ?? '');
        $mobile = trim($_POST['mobile_number'] ?? '');
        $pass   = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || $pass === '') {
            json_response('error', 'Please fill in the name, email and starting password.');
        }
        if ($roleId === false) {
            json_response('error', 'Please choose a role.');
        }
        $roleQuery = $pdo->prepare("SELECT id, role FROM roles WHERE id = ? AND role IN ('Admin', 'SA2')");
        $roleQuery->execute([$roleId]);
        $role = $roleQuery->fetch();
        if (!$role) {
            json_response('error', 'Please choose a valid staff role.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_response('error', 'Please enter a valid email address.');
        }
        if (strlen($pass) < 8) {
            json_response('error', 'The password must be at least 8 characters.');
        }
        foreach (['staffs', 'planholders'] as $table) {
            $chk = $pdo->prepare("SELECT id FROM $table WHERE email = ?");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                json_response('error', 'That email is already used by another account.');
            }
        }
        $pdo->prepare('INSERT INTO staffs (role_id, full_name, email, mobile_number, password_hash) VALUES (?, ?, ?, ?, ?)')
            ->execute([$roleId, $name, $email, $mobile !== '' ? $mobile : null, password_hash($pass, PASSWORD_BCRYPT)]);
        json_response('success', $name . ' was added as ' . $role['role'] . '.');
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['staff_id']) {
            json_response('error', 'You can\'t turn off your own account.');
        }
        $pdo->prepare('UPDATE staffs SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        json_response('success', 'The account was updated.');
    }

    if ($action === 'password') {
        $id = (int)($_POST['id'] ?? 0);
        $pass = $_POST['password'] ?? '';
        if (strlen($pass) < 8) {
            json_response('error', 'The password must be at least 8 characters.');
        }
        $upd = $pdo->prepare('UPDATE staffs SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($pass, PASSWORD_BCRYPT), $id]);
        json_response('success', 'The password was changed.');
    }

    json_response('error', 'Unknown action.');

} catch (PDOException $e) {
    error_log('Staff management database error: ' . $e->getMessage());
    json_response('error', 'Something went wrong. Please try again.');
}

<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

require_admin_json();          // only an Admin can manage roles
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'add') {
        $role = trim($_POST['role'] ?? '');
        if ($role === '') {
            json_response('error', 'Please enter a role name.');
        }

        $chk = $pdo->prepare('SELECT id FROM roles WHERE role = ?');
        $chk->execute([$role]);
        if ($chk->fetch()) {
            json_response('error', 'That role already exists.');
        }

        // This INSERT fires before_role_insert (and role_inserted after it)
        $pdo->prepare('INSERT INTO roles (role) VALUES (?)')->execute([$role]);
        json_response('success', 'The role "' . $role . '" was added.');
    }

    if ($action === 'update') {
        $id   = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        $role = trim($_POST['role'] ?? '');
        if ($id === false || $role === '') {
            json_response('error', 'Please enter a role name.');
        }

        $chk = $pdo->prepare('SELECT id FROM roles WHERE role = ? AND id <> ?');
        $chk->execute([$role, $id]);
        if ($chk->fetch()) {
            json_response('error', 'That role name is already used.');
        }

        // This UPDATE fires before_role_update (and role_updated after it)
        $pdo->prepare('UPDATE roles SET role = ? WHERE id = ?')->execute([$role, $id]);
        json_response('success', 'The role was updated.');
    }

    json_response('error', 'Unknown action.');

} catch (PDOException $e) {
    error_log('Role management database error: ' . $e->getMessage());
    json_response('error', 'Something went wrong. Please try again.');
}
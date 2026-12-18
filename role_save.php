<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

require_admin_json(); 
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

        $pdo->prepare('UPDATE roles SET role = ? WHERE id = ?')->execute([$role, $id]);
        json_response('success', 'The role was updated.');
    }

    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        if ($id === false) {
            json_response('error', 'Invalid role.');
        }

        $find = $pdo->prepare('SELECT id, role FROM roles WHERE id = ?');
        $find->execute([$id]);
        $row = $find->fetch();
        if (!$row) {
            json_response('error', 'That role no longer exists.');
        }

        if (in_array($row['role'], ['Admin', 'SA2', 'Planholder'], true)) {
            json_response('error', 'The "' . $row['role'] . '" role is used by the system and cannot be deleted.');
        }

        $used = $pdo->prepare('SELECT COUNT(*) FROM staffs WHERE role_id = ?');
        $used->execute([$id]);
        if ((int)$used->fetchColumn() > 0) {
            json_response('error', 'This role is assigned to staff accounts. Reassign or remove them first.');
        }

        $pdo->prepare('DELETE FROM roles WHERE id = ?')->execute([$id]);
        json_response('success', 'The role "' . $row['role'] . '" was deleted.');
    }

    json_response('error', 'Unknown action.');

} catch (PDOException $e) {
    error_log('Role management database error: ' . $e->getMessage());
    json_response('error', 'Something went wrong. Please try again.');
}
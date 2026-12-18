<?php
/**
 * A planholder replaces their SSS / TIN ID photos.
 * The residential address can NOT be changed here (staff change it if needed).
 */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$id = require_planholder_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

try {
    $current = $pdo->prepare('SELECT sss_photo, tin_photo FROM planholders WHERE id = ?');
    $current->execute([$id]);
    $row = $current->fetch();
    if (!$row) {
        json_response('error', 'Your account could not be found. Please log in again.');
    }

    $newSss = save_id_photo($_FILES['sss_photo'] ?? [], 'sss');
    $newTin = save_id_photo($_FILES['tin_photo'] ?? [], 'tin');

    if (!$newSss && !$newTin) {
        json_response('error', 'Please choose a photo to upload first.');
    }

    $sets = [];
    $params = ['id' => $id];
    if ($newSss) { $sets[] = 'sss_photo = :sss_photo'; $params['sss_photo'] = $newSss; }
    if ($newTin) { $sets[] = 'tin_photo = :tin_photo'; $params['tin_photo'] = $newTin; }

    $pdo->prepare('UPDATE planholders SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);

    // Remove the old files only after the new ones are saved.
    if ($newSss && !empty($row['sss_photo']) && is_file(UPLOAD_DIR . $row['sss_photo'])) { unlink(UPLOAD_DIR . $row['sss_photo']); }
    if ($newTin && !empty($row['tin_photo']) && is_file(UPLOAD_DIR . $row['tin_photo'])) { unlink(UPLOAD_DIR . $row['tin_photo']); }

    json_response('success', 'Your ID photo was saved.');

} catch (Exception $e) {
    json_response('error', $e->getMessage());
}

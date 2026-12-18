<?php
/** A planholder deletes one of THEIR OWN beneficiaries (at least 1 must remain). */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$planholderId = require_planholder_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$id = (int)($_POST['id'] ?? 0);

try {
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM beneficiaries WHERE planholder_id = ?');
    $cnt->execute([$planholderId]);
    if ((int)$cnt->fetchColumn() <= 1) {
        json_response('error', 'You must keep at least 1 beneficiary. Add another one first, or edit this one instead.');
    }

    $del = $pdo->prepare('DELETE FROM beneficiaries WHERE id = ? AND planholder_id = ?');
    $del->execute([$id, $planholderId]);
    if ($del->rowCount() === 0) {
        json_response('error', 'That beneficiary could not be found.');
    }
    json_response('success', 'The beneficiary was deleted.');

} catch (Exception $e) {
    json_response('error', 'We could not delete the beneficiary. Please try again.');
}

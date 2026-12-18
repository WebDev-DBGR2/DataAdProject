<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

require_staff_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$id = (int)($_POST['id'] ?? 0);
if (!$id) {
    json_response('error', 'Plan not found.');
}

try {
    $stmt = $pdo->prepare('SELECT slug, name FROM plans WHERE id = ?');
    $stmt->execute([$id]);
    $plan = $stmt->fetch();
    if (!$plan) {
        json_response('error', 'That plan no longer exists.');
    }

    $cnt = $pdo->prepare('SELECT COUNT(*) FROM carts WHERE plan_id = ?');
    $cnt->execute([$id]);

    if ((int)$cnt->fetchColumn() > 0) {
        // Planholders already applied: keep the record, just hide the plan.
        $pdo->prepare('UPDATE plans SET is_active = 0 WHERE id = ?')->execute([$id]);
        json_response('success', $plan['name'] . ' has applications from planholders, so it was hidden instead of erased.');
    }

    $pdo->prepare('DELETE FROM plans WHERE id = ?')->execute([$id]);
    remove_plan_images($plan['slug']);
    json_response('success', $plan['name'] . ' was deleted.');

} catch (Exception $e) {
    json_response('error', 'Could not delete the plan. Please try again.');
}

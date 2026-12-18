<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}
if (empty($_SESSION['planholder_id'])) {
    json_response('login_required', 'Please log in to reserve a plan.');
}

$planholderId = (int)$_SESSION['planholder_id'];
$body  = json_decode(file_get_contents('php://input'), true);
$items = is_array($body['items'] ?? null) ? $body['items'] : [];

if (!$items) {
    json_response('error', 'Your cart is empty.');
}
if (count($items) > 20) {
    json_response('error', 'Too many items in the cart.');
}

try {
    $planStmt = $pdo->prepare('SELECT id, name, monthly_5yr, monthly_7yr FROM plans WHERE id = ? AND is_active = 1');
    $lines = [];

    foreach ($items as $it) {
        $planId = (int)($it['id'] ?? 0);
        $term   = (int)($it['term'] ?? 0);
        $qty    = (int)($it['qty'] ?? 0);

        if ($qty < 1 || $qty > 10 || !in_array($term, [5, 7], true)) {
            json_response('error', 'One of the items in your cart is not valid. Please remove it and add it again.');
        }

        $planStmt->execute([$planId]);
        $plan = $planStmt->fetch();
        if (!$plan) {
            json_response('error', 'One of the plans in your cart is no longer available.');
        }

        // The price always comes from the database, never from the browser.
        $price = $term === 5 ? $plan['monthly_5yr'] : $plan['monthly_7yr'];
        if ($price === null) {
            json_response('error', $plan['name'] . ' is not offered with a ' . $term . '-year term.');
        }

        $lines[] = ['plan_id' => $planId, 'term' => $term, 'qty' => $qty, 'price' => $price];
    }

    $pdo->beginTransaction();
    $ins = $pdo->prepare('
        INSERT INTO carts (planholder_id, plan_id, term_years, quantity, monthly_amount)
        VALUES (:ph, :plan, :term, :qty, :price)
    ');
    foreach ($lines as $l) {
        $ins->execute([
            'ph' => $planholderId, 'plan' => $l['plan_id'], 'term' => $l['term'],
            'qty' => $l['qty'], 'price' => $l['price'],
        ]);
    }
    $pdo->commit();

    $n = count($lines);
    json_response('success', 'Your plan application' . ($n > 1 ? 's were' : ' was') . ' saved.');

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response('error', 'We could not save your application. Please try again.');
}

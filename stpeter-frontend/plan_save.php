<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

require_staff_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$id          = (int)($_POST['id'] ?? 0);
$name        = trim($_POST['name'] ?? '');
$material    = trim($_POST['material'] ?? '');
$desc        = trim($_POST['description'] ?? '');
$active      = isset($_POST['active']) && $_POST['active'] === '1' ? 1 : 0;
$p5raw       = trim((string)($_POST['monthly_5yr'] ?? ''));
$p7raw       = trim((string)($_POST['monthly_7yr'] ?? ''));

if ($name === '' || $desc === '') {
    json_response('error', 'Please enter the plan name and a short description.');
}
if (mb_strlen($name) > 100 || mb_strlen($desc) > 255) {
    json_response('error', 'The name or description is too long.');
}
if (!in_array($material, ['Metal', 'Wood'], true)) {
    json_response('error', 'Please choose Metal or Wood.');
}
if (!is_numeric($p5raw) || (float)$p5raw <= 0) {
    json_response('error', 'Please enter the 5-year monthly payment.');
}
$p5 = round((float)$p5raw, 2);
$p7 = null;
if ($p7raw !== '') {
    if (!is_numeric($p7raw) || (float)$p7raw <= 0) {
        json_response('error', 'The 7-year monthly payment must be a positive number, or left empty.');
    }
    $p7 = round((float)$p7raw, 2);
}

try {
    if ($id) {
        $cur = $pdo->prepare('SELECT slug FROM plans WHERE id = ?');
        $cur->execute([$id]);
        $row = $cur->fetch();
        if (!$row) {
            json_response('error', 'That plan no longer exists.');
        }
        $slug = $row['slug'];                        // never changes, so its picture stays linked
        $picture = save_plan_image($_FILES['picture'] ?? [], $slug);

        $upd = $pdo->prepare('
            UPDATE plans SET name = ?, material = ?, monthly_5yr = ?, monthly_7yr = ?, memorial_service = ?, is_active = ?
            WHERE id = ?
        ');
        $upd->execute([$name, $material, $p5, $p7, $desc, $active, $id]);
        json_response('success', 'The plan was updated.');
    }

    // New plan: make a unique slug from the name.
    $base = slugify($name);
    $slug = $base;
    $n = 2;
    $exists = $pdo->prepare('SELECT id FROM plans WHERE slug = ?');
    while (true) {
        $exists->execute([$slug]);
        if (!$exists->fetch()) {
            break;
        }
        $slug = $base . '-' . $n++;
    }
    $picture = save_plan_image($_FILES['picture'] ?? [], $slug);
    $order = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM plans')->fetchColumn();

    $ins = $pdo->prepare('
        INSERT INTO plans (slug, name, material, monthly_5yr, monthly_7yr, memorial_service, sort_order, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([$slug, $name, $material, $p5, $p7, $desc, $order, $active]);
    json_response('success', 'The plan was added.');

} catch (Exception $e) {
    json_response('error', $e->getMessage());
}

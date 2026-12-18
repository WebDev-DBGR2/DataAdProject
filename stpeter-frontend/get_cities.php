<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$province_id = (int)($_GET['province_id'] ?? 0);
if (!$province_id) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare('SELECT id, city FROM cities WHERE province_id = ? ORDER BY city');
$stmt->execute([$province_id]);
echo json_encode($stmt->fetchAll());

<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$city_id = (int)($_GET['city_id'] ?? 0);
if (!$city_id) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare('SELECT id, barangay FROM barangays WHERE city_id = ? ORDER BY barangay');
$stmt->execute([$city_id]);
echo json_encode($stmt->fetchAll());

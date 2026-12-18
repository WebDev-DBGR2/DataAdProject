<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

require_staff_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$id = (int)($_POST['id'] ?? 0);

$required = ['last_name', 'first_name', 'house_street', 'province_id', 'city_id', 'barangay_id',
             'zip_code', 'birthday', 'birthplace', 'sex', 'civil_status', 'mobile_number', 'email'];
foreach ($required as $f) {
    if (!isset($_POST[$f]) || trim((string)$_POST[$f]) === '') {
        json_response('error', 'Please fill in all required fields.');
    }
}

$d = [
    'last_name'     => trim($_POST['last_name']),
    'first_name'    => trim($_POST['first_name']),
    'middle_name'   => trim($_POST['middle_name'] ?? ''),
    'house_street'  => trim($_POST['house_street']),
    'province_id'   => (int)$_POST['province_id'],
    'city_id'       => (int)$_POST['city_id'],
    'barangay_id'   => (int)$_POST['barangay_id'],
    'zip_code'      => trim($_POST['zip_code']),
    'birthday'      => trim($_POST['birthday']),
    'birthplace'    => trim($_POST['birthplace']),
    'sex'           => trim($_POST['sex']),
    'civil_status'  => trim($_POST['civil_status']),
    'sss_number'    => trim($_POST['sss_number'] ?? ''),
    'tin_number'    => trim($_POST['tin_number'] ?? ''),
    'mobile_number' => trim($_POST['mobile_number']),
    'email'         => trim($_POST['email']),
];

if (!in_array($d['sex'], ['Male', 'Female'], true)) {
    json_response('error', 'Please select a valid sex.');
}
if (!in_array($d['civil_status'], ['Single', 'Married', 'Widowed', 'Separated', 'Divorced'], true)) {
    json_response('error', 'Please select a valid civil status.');
}
if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
    json_response('error', 'Please enter a valid email address.');
}
$bd = DateTime::createFromFormat('Y-m-d', $d['birthday']);
if (!$bd || $bd->format('Y-m-d') !== $d['birthday'] || $bd > new DateTime('today')) {
    json_response('error', 'Please enter a valid birthday.');
}

try {
    $cur = $pdo->prepare('SELECT sss_photo, tin_photo FROM planholders WHERE id = ?');
    $cur->execute([$id]);
    $row = $cur->fetch();
    if (!$row) {
        json_response('error', 'That planholder no longer exists.');
    }

    // Email must be unique across planholders and staff.
    $dup = $pdo->prepare('SELECT id FROM planholders WHERE email = ? AND id <> ?');
    $dup->execute([$d['email'], $id]);
    if ($dup->fetch()) {
        json_response('error', 'Another planholder already uses that email.');
    }
    $dupStaff = $pdo->prepare('SELECT id FROM staffs WHERE email = ?');
    $dupStaff->execute([$d['email']]);
    if ($dupStaff->fetch()) {
        json_response('error', 'That email belongs to a staff account.');
    }

    $addr = $pdo->prepare('
        SELECT b.id FROM barangays b JOIN cities c ON b.city_id = c.id
        WHERE b.id = ? AND c.id = ? AND c.province_id = ?
    ');
    $addr->execute([$d['barangay_id'], $d['city_id'], $d['province_id']]);
    if (!$addr->fetch()) {
        json_response('error', 'Please select a valid province, city, and barangay.');
    }

    $newSss = save_id_photo($_FILES['sss_photo'] ?? [], 'sss');
    $newTin = save_id_photo($_FILES['tin_photo'] ?? [], 'tin');

    $sql = 'UPDATE planholders SET
                last_name = :last_name, first_name = :first_name, middle_name = :middle_name,
                house_street = :house_street, province_id = :province_id, city_id = :city_id,
                barangay_id = :barangay_id, zip_code = :zip_code,
                birthday = :birthday, birthplace = :birthplace, sex = :sex, civil_status = :civil_status,
                sss_number = :sss_number, tin_number = :tin_number,
                mobile_number = :mobile_number, email = :email';
    $params = $d + ['id' => $id];
    if ($newSss) { $sql .= ', sss_photo = :sss_photo'; $params['sss_photo'] = $newSss; }
    if ($newTin) { $sql .= ', tin_photo = :tin_photo'; $params['tin_photo'] = $newTin; }
    $sql .= ' WHERE id = :id';

    $pdo->prepare($sql)->execute($params);

    if ($newSss && !empty($row['sss_photo']) && is_file(UPLOAD_DIR . $row['sss_photo'])) { unlink(UPLOAD_DIR . $row['sss_photo']); }
    if ($newTin && !empty($row['tin_photo']) && is_file(UPLOAD_DIR . $row['tin_photo'])) { unlink(UPLOAD_DIR . $row['tin_photo']); }

    json_response('success', 'The planholder\'s information was saved.');

} catch (Exception $e) {
    json_response('error', $e->getMessage());
}

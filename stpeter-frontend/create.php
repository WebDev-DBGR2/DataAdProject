<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

// ---- Planholder: required fields ----
$required = [
    'last_name', 'first_name', 'house_street', 'province_id', 'city_id', 'barangay_id',
    'zip_code', 'birthday', 'birthplace', 'sex', 'civil_status',
    'mobile_number', 'email', 'password', 'confirm_password'
];
foreach ($required as $field) {
    if (!isset($_POST[$field]) || trim((string)$_POST[$field]) === '') {
        json_response('error', 'Please fill in all required fields.');
    }
}

if ($_POST['password'] !== $_POST['confirm_password']) {
    json_response('error', 'Passwords do not match.');
}
if (strlen($_POST['password']) < 8) {
    json_response('error', 'Password must be at least 8 characters.');
}
if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    json_response('error', 'Please enter a valid email address.');
}

$last_name     = trim($_POST['last_name']);
$first_name    = trim($_POST['first_name']);
$middle_name   = trim($_POST['middle_name'] ?? '');
$house_street  = trim($_POST['house_street']);
$province_id   = (int)$_POST['province_id'];
$city_id       = (int)$_POST['city_id'];
$barangay_id   = (int)$_POST['barangay_id'];
$zipcode       = trim($_POST['zip_code']);
$birthday      = trim($_POST['birthday']);
$birthplace    = trim($_POST['birthplace']);
$sex           = trim($_POST['sex']);
$civil_status  = trim($_POST['civil_status']);
$sss_number    = trim($_POST['sss_number'] ?? '');
$tin_number    = trim($_POST['tin_number'] ?? '');
$mobile_number = trim($_POST['mobile_number']);
$email         = trim($_POST['email']);
$password_hash = password_hash($_POST['password'], PASSWORD_BCRYPT);

if (!in_array($sex, ['Male', 'Female'], true)) {
    json_response('error', 'Please select a valid sex.');
}
if (!in_array($civil_status, ['Single', 'Married', 'Widowed', 'Separated', 'Divorced'], true)) {
    json_response('error', 'Please select a valid civil status.');
}

// Birthday must be a real date that is not in the future (age is worked out from it when needed).
$bd = DateTime::createFromFormat('Y-m-d', $birthday);
if (!$bd || $bd->format('Y-m-d') !== $birthday || $bd > new DateTime('today')) {
    json_response('error', 'Please enter a valid birthday.');
}

// ---- Beneficiaries ----
$validRelationships = ['Spouse', 'Child', 'Parent', 'Sibling', 'Other'];
$rawBeneficiaries = isset($_POST['beneficiaries']) && is_array($_POST['beneficiaries']) ? $_POST['beneficiaries'] : [];
$beneficiaries = [];

foreach ($rawBeneficiaries as $b) {
    if (!is_array($b)) {
        continue;
    }
    $bl  = trim($b['last_name'] ?? '');
    $bf  = trim($b['first_name'] ?? '');
    $bm  = trim($b['middle_name'] ?? '');
    $br  = trim($b['relationship'] ?? '');
    $ba  = trim((string)($b['age'] ?? ''));
    $bc  = trim($b['contact_number'] ?? '');
    $same = ($b['same_address'] ?? '') === '1';

    // A completely blank row is ignored.
    if ($bl === '' && $bf === '' && $br === '' && $ba === '') {
        continue;
    }
    if ($bl === '' || $bf === '' || $br === '' || $ba === '') {
        json_response('error', 'Each beneficiary needs a last name, first name, relationship, and age.');
    }
    if (!in_array($br, $validRelationships, true)) {
        json_response('error', 'Please select a valid relationship for each beneficiary.');
    }
    if (!ctype_digit($ba) || (int)$ba > 120) {
        json_response('error', 'Please enter a valid age (0 to 120) for each beneficiary.');
    }

    if ($same) {
        $addr = [
            'house_street' => $house_street, 'province_id' => $province_id,
            'city_id' => $city_id, 'barangay_id' => $barangay_id, 'zip_code' => $zipcode,
        ];
    } else {
        $addr = [
            'house_street' => trim($b['house_street'] ?? ''),
            'province_id'  => (int)($b['province_id'] ?? 0),
            'city_id'      => (int)($b['city_id'] ?? 0),
            'barangay_id'  => (int)($b['barangay_id'] ?? 0),
            'zip_code'      => trim($b['zip_code'] ?? ''),
        ];
        if ($addr['house_street'] === '' || $addr['zip_code'] === ''
            || !$addr['province_id'] || !$addr['city_id'] || !$addr['barangay_id']) {
            json_response('error', 'Please complete the address of each beneficiary (or tick "same address as me").');
        }
    }

    $beneficiaries[] = [
        'last_name' => $bl, 'first_name' => $bf, 'middle_name' => $bm,
        'relationship' => $br, 'age' => (int)$ba, 'contact_number' => $bc,
    ] + $addr;
}

if (empty($beneficiaries)) {
    json_response('error', 'Please add at least one beneficiary.');
}
if (count($beneficiaries) > MAX_BENEFICIARIES) {
    json_response('error', 'You can add up to ' . MAX_BENEFICIARIES . ' beneficiaries.');
}

try {
    // Existing account?
    $check = $pdo->prepare('SELECT id FROM planholders WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetch()) {
        json_response('error', 'That email is already registered. Try logging in instead.');
    }
    $checkStaff = $pdo->prepare('SELECT id FROM staffs WHERE email = ?');
    $checkStaff->execute([$email]);
    if ($checkStaff->fetch()) {
        json_response('error', 'That email is already registered. Try logging in instead.');
    }

    // Every address (planholder + each beneficiary) must be a real province > city > barangay chain.
    $addrCheck = $pdo->prepare('
        SELECT b.id FROM barangays b
        JOIN cities c ON b.city_id = c.id
        WHERE b.id = ? AND c.id = ? AND c.province_id = ?
    ');
    $addrCheck->execute([$barangay_id, $city_id, $province_id]);
    if (!$addrCheck->fetch()) {
        json_response('error', 'Please select a valid province, city, and barangay for your address.');
    }
    foreach ($beneficiaries as $i => $b) {
        $addrCheck->execute([$b['barangay_id'], $b['city_id'], $b['province_id']]);
        if (!$addrCheck->fetch()) {
            json_response('error', 'Please select a valid province, city, and barangay for beneficiary ' . ($i + 1) . '.');
        }
    }

    // ID photos are optional at registration (they can be added later from the profile).
    $sss_photo = save_id_photo($_FILES['sss_photo'] ?? [], 'sss');
    $tin_photo = save_id_photo($_FILES['tin_photo'] ?? [], 'tin');

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('
        INSERT INTO planholders (
            last_name, first_name, middle_name,
            house_street, province_id, city_id, barangay_id, zip_code,
            birthday, birthplace, sex, civil_status,
            sss_number, sss_photo, tin_number, tin_photo,
            mobile_number, email, password
        ) VALUES (
            :last_name, :first_name, :middle_name,
            :house_street, :province_id, :city_id, :barangay_id, :zip_code,
            :birthday, :birthplace, :sex, :civil_status,
            :sss_number, :sss_photo, :tin_number, :tin_photo,
            :mobile_number, :email, :password
        )
    ');
    $stmt->execute([
        'last_name' => $last_name, 'first_name' => $first_name, 'middle_name' => $middle_name,
        'house_street' => $house_street, 'province_id' => $province_id, 'city_id' => $city_id,
        'barangay_id' => $barangay_id, 'zip_code' => $zipcode,
        'birthday' => $birthday, 'birthplace' => $birthplace, 'sex' => $sex, 'civil_status' => $civil_status,
        'sss_number' => $sss_number, 'sss_photo' => $sss_photo, 'tin_number' => $tin_number, 'tin_photo' => $tin_photo,
        'mobile_number' => $mobile_number, 'email' => $email, 'password' => $password_hash,
    ]);

    $planholder_id = $pdo->lastInsertId();

    $benStmt = $pdo->prepare('
        INSERT INTO beneficiaries (
            planholder_id, last_name, first_name, middle_name, relationship, age, contact_number,
            house_street, province_id, city_id, barangay_id, zip_code
        ) VALUES (
            :planholder_id, :last_name, :first_name, :middle_name, :relationship, :age, :contact_number,
            :house_street, :province_id, :city_id, :barangay_id, :zip_code
        )
    ');
    foreach ($beneficiaries as $b) {
        $benStmt->execute([
            'planholder_id' => $planholder_id,
            'last_name' => $b['last_name'], 'first_name' => $b['first_name'], 'middle_name' => $b['middle_name'],
            'relationship' => $b['relationship'], 'age' => $b['age'], 'contact_number' => $b['contact_number'],
            'house_street' => $b['house_street'], 'province_id' => $b['province_id'],
            'city_id' => $b['city_id'], 'barangay_id' => $b['barangay_id'], 'zip_code' => $b['zip_code'],
        ]);
    }

    $pdo->commit();

    json_response('success', 'Registration complete! Redirecting you to log in…');

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response('error', $e->getMessage());
}

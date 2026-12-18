<?php
/**
 * A planholder adds or updates one of THEIR OWN beneficiaries.
 * - the planholder is always taken from the login session (never from the form)
 * - at most MAX_BENEFICIARIES (3) per planholder, enforced here on the server
 */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$planholderId = require_planholder_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Invalid request method.');
}

$id    = (int)($_POST['id'] ?? 0);           // 0 = add a new one
$last  = trim($_POST['last_name'] ?? '');
$first = trim($_POST['first_name'] ?? '');
$mid   = trim($_POST['middle_name'] ?? '');
$rel   = trim($_POST['relationship'] ?? '');
$age   = trim((string)($_POST['age'] ?? ''));
$tel   = trim($_POST['contact_number'] ?? '');
$same  = ($_POST['same_address'] ?? '') === '1';

if ($last === '' || $first === '' || $rel === '' || $age === '') {
    json_response('error', 'Please enter the last name, first name, relationship, and age.');
}
if (!in_array($rel, ['Spouse', 'Child', 'Parent', 'Sibling', 'Other'], true)) {
    json_response('error', 'Please choose a valid relationship.');
}
if (!ctype_digit($age) || (int)$age > 120) {
    json_response('error', 'Please enter a valid age (0 to 120).');
}

try {
    if ($same) {
        $me = $pdo->prepare('SELECT house_street, province_id, city_id, barangay_id, zip_code FROM planholders WHERE id = ?');
        $me->execute([$planholderId]);
        $addr = $me->fetch();
        if (!$addr) {
            json_response('error', 'Your account could not be found. Please log in again.');
        }
    } else {
        $addr = [
            'house_street' => trim($_POST['house_street'] ?? ''),
            'province_id'  => (int)($_POST['province_id'] ?? 0),
            'city_id'      => (int)($_POST['city_id'] ?? 0),
            'barangay_id'  => (int)($_POST['barangay_id'] ?? 0),
            'zip_code'      => trim($_POST['zip_code'] ?? ''),
        ];
        if ($addr['house_street'] === '' || $addr['zip_code'] === ''
            || !$addr['province_id'] || !$addr['city_id'] || !$addr['barangay_id']) {
            json_response('error', 'Please complete the address (or tick "same address as me").');
        }
    }

    // The address must be a real province > city > barangay chain.
    $chk = $pdo->prepare('
        SELECT b.id FROM barangays b JOIN cities c ON b.city_id = c.id
        WHERE b.id = ? AND c.id = ? AND c.province_id = ?
    ');
    $chk->execute([$addr['barangay_id'], $addr['city_id'], $addr['province_id']]);
    if (!$chk->fetch()) {
        json_response('error', 'Please select a valid province, city, and barangay.');
    }

    $values = [
        'last_name' => $last, 'first_name' => $first, 'middle_name' => $mid,
        'relationship' => $rel, 'age' => (int)$age, 'contact_number' => $tel,
        'house_street' => $addr['house_street'], 'province_id' => $addr['province_id'],
        'city_id' => $addr['city_id'], 'barangay_id' => $addr['barangay_id'], 'zip_code' => $addr['zip_code'],
    ];

    if ($id) {
        // Update: only if this beneficiary belongs to the logged-in planholder.
        $own = $pdo->prepare('SELECT id FROM beneficiaries WHERE id = ? AND planholder_id = ?');
        $own->execute([$id, $planholderId]);
        if (!$own->fetch()) {
            json_response('error', 'That beneficiary could not be found.');
        }
        $pdo->prepare('
            UPDATE beneficiaries SET
                last_name = :last_name, first_name = :first_name, middle_name = :middle_name,
                relationship = :relationship, age = :age, contact_number = :contact_number,
                house_street = :house_street, province_id = :province_id, city_id = :city_id,
                barangay_id = :barangay_id, zip_code = :zip_code
            WHERE id = :id AND planholder_id = :ph
        ')->execute($values + ['id' => $id, 'ph' => $planholderId]);
        json_response('success', 'The beneficiary was updated.');
    }

    // Add: respect the limit.
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM beneficiaries WHERE planholder_id = ?');
    $cnt->execute([$planholderId]);
    if ((int)$cnt->fetchColumn() >= MAX_BENEFICIARIES) {
        json_response('error', 'You can have up to ' . MAX_BENEFICIARIES . ' beneficiaries. Please remove one before adding another.');
    }
    $pdo->prepare('
        INSERT INTO beneficiaries (
            planholder_id, last_name, first_name, middle_name, relationship, age, contact_number,
            house_street, province_id, city_id, barangay_id, zip_code
        ) VALUES (
            :ph, :last_name, :first_name, :middle_name, :relationship, :age, :contact_number,
            :house_street, :province_id, :city_id, :barangay_id, :zip_code
        )
    ')->execute($values + ['ph' => $planholderId]);
    json_response('success', 'The beneficiary was added.');

} catch (Exception $e) {
    json_response('error', 'We could not save the beneficiary. Please try again.');
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Validator.php';
require_once __DIR__ . '/../app/Mailer.php';
require_once __DIR__ . '/../app/Audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

Csrf::requireValid();
$input = get_json_input();

$name = Validator::cleanString($input['complainant_name'] ?? '', 120);
$phone = Validator::cleanString($input['complainant_phone'] ?? '', 30);
$email = Validator::cleanString($input['complainant_email'] ?? '', 160);
$role = Validator::cleanString($input['complainant_role'] ?? 'tenant', 20);
$category = Validator::cleanString($input['category'] ?? 'other', 40);
$trackingId = Validator::cleanString($input['tracking_id'] ?? '', 40);
$propertyId = !empty($input['property_id']) ? (int)$input['property_id'] : null;
$subject = Validator::cleanString($input['subject'] ?? '', 180);
$description = Validator::cleanString($input['description'] ?? '', 2500);

$validRoles = ['tenant', 'landlord', 'neighbor', 'other'];
$validCats = ['illegal_eviction', 'unapproved_rent_hike', 'deposit_dispute', 'property_damage', 'fraud_suspected', 'other'];

if ($name === '' || !Validator::isValidNigerianPhone($phone) || $subject === '' || strlen($description) < 10) {
    json_response(['ok' => false, 'error' => 'Please complete your name, valid phone number, subject, and a detailed description (at least 10 characters).'], 422);
}
if (!in_array($role, $validRoles, true)) {
    $role = 'other';
}
if (!in_array($category, $validCats, true)) {
    $category = 'other';
}

$refCode = generate_code('CMP', 4);
$pdo = Database::pdo();
$stmt = $pdo->prepare(
    'INSERT INTO complaints (reference_code, tracking_id, property_id, complainant_name, complainant_phone, complainant_email, complainant_role, category, subject, description)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $refCode,
    $trackingId !== '' ? strtoupper($trackingId) : null,
    $propertyId,
    $name,
    $phone,
    $email !== '' ? $email : null,
    $role,
    $category,
    $subject,
    $description,
]);
$complaintId = (int)$pdo->lastInsertId();

if ($email !== '' && Validator::isValidEmail($email)) {
    Mailer::notify('tenant', null, $email, 'email', 'Complaint Logged: ' . $refCode, "Your dispute '{$subject}' has been logged with KSHRA Compliance Desk under reference {$refCode}.");
}

Audit::log('tenant', null, $name, 'complaint_submitted', 'complaint', $refCode, ['category' => $category]);

json_response([
    'ok'             => true,
    'reference_code' => $refCode,
    'complaint_id'   => $complaintId,
]);

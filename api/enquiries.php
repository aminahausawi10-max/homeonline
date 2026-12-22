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

$propertyId = (int)($input['property_id'] ?? 0);
$name = Validator::cleanString($input['sender_name'] ?? '', 120);
$phone = Validator::cleanString($input['sender_phone'] ?? '', 30);
$email = Validator::cleanString($input['sender_email'] ?? '', 160);
$message = Validator::cleanString($input['message'] ?? '', 1500);

if ($propertyId <= 0 || $name === '' || !Validator::isValidNigerianPhone($phone) || !Validator::isValidEmail($email) || strlen($message) < 5) {
    json_response(['ok' => false, 'error' => 'Please enter your name, valid phone number, valid email address, and enquiry message.'], 422);
}

$pdo = Database::pdo();
$propStmt = $pdo->prepare('SELECT p.id, p.title, p.landlord_id, l.email AS landlord_email, l.phone AS landlord_phone FROM properties p JOIN landlords l ON l.id = p.landlord_id WHERE p.id = ?');
$propStmt->execute([$propertyId]);
$prop = $propStmt->fetch();

if (!$prop) {
    json_response(['ok' => false, 'error' => 'Property not found.'], 404);
}

$stmt = $pdo->prepare(
    'INSERT INTO property_enquiries (property_id, landlord_id, sender_name, sender_email, sender_phone, message)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$propertyId, (int)$prop['landlord_id'], $name, $email, $phone, $message]);
$enquiryId = (int)$pdo->lastInsertId();

Mailer::notify(
    'landlord',
    (int)$prop['landlord_id'],
    $prop['landlord_email'],
    'email',
    'New Property Enquiry: ' . $prop['title'],
    "Prospective tenant {$name} ({$phone}, {$email}) sent an enquiry: {$message}"
);

Audit::log('tenant', null, $name, 'enquiry_submitted', 'property_enquiry', $enquiryId, ['property_id' => $propertyId]);

json_response([
    'ok' => true,
    'message' => 'Your enquiry has been delivered to the KSHRA Property & Landlord Desk.',
]);

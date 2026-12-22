<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Validator.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/PaymentGateway.php';
require_once __DIR__ . '/../app/Audit.php';
require_once __DIR__ . '/../app/Mailer.php';

$user = Auth::requireUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

Csrf::requireValid();
$input = get_json_input();

$propertyId = (int)($input['property_id'] ?? 0);
$method = Validator::cleanString($input['payment_method'] ?? 'Bank Transfer', 40);

$pdo = Database::pdo();
$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND verification_status = 'verified' AND listing_status = 'active' LIMIT 1");
$stmt->execute([$propertyId]);
$prop = $stmt->fetch();

if (!$prop) {
    json_response(['ok' => false, 'error' => 'Selected property is not available.'], 404);
}

$basePrice = (int)$prop['annual_rent'];
$option = $prop['listing_option'] ?: 'rent';
$taxSummary = compute_property_taxes($pdo, $basePrice, $option);

$init = PaymentGateway::initialize([
    'amount_naira' => $taxSummary['total_payable'],
    'email'        => $user['email'],
    'callback_url' => app_base_url() . '/account.php',
    'tracking_id'  => $user['user_code'],
    'property_id'  => $propertyId,
]);

if (!$init['ok']) {
    json_response($init, 502);
}

$txRef = $init['reference'];
$pdo->prepare(
    'INSERT INTO user_transactions (transaction_ref, user_id, property_id, listing_option, base_price, taxes_json, total_taxes, total_payable, payment_method, payment_provider, payment_status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_verification")'
)->execute([
    $txRef,
    (int)$user['id'],
    $propertyId,
    $option,
    $basePrice,
    json_encode($taxSummary['items'], JSON_UNESCAPED_UNICODE),
    $taxSummary['total_taxes'],
    $taxSummary['total_payable'],
    $method,
    $init['provider'],
]);

Mailer::notify('tenant', (int)$user['id'], $user['email'], 'email', 'Property Payment Reference: ' . $txRef, "Payment reference {$txRef} for {$prop['title']} (" . format_naira($taxSummary['total_payable']) . ") has been created.");
Audit::log('tenant', (int)$user['id'], $user['full_name'], 'user_payment_initialized', 'user_transaction', $txRef, ['property_id' => $propertyId]);

json_response([
    'ok'                => true,
    'transaction_ref'   => $txRef,
    'provider'          => $init['provider'],
    'payment_status'    => $init['payment_status'],
    'requires_redirect' => $init['requires_redirect'] ?? false,
    'authorization_url' => $init['authorization_url'] ?? null,
    'notice'            => $init['notice'],
]);

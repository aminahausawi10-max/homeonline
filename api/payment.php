<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Validator.php';
require_once __DIR__ . '/../app/PaymentGateway.php';
require_once __DIR__ . '/../app/Audit.php';

$pdo = Database::pdo();

// Callback verify redirect from Paystack (?action=verify&reference=...)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'verify') {
    $ref = trim((string)($_GET['reference'] ?? ''));
    if ($ref === '') {
        json_response(['ok' => false, 'error' => 'Missing payment reference.'], 400);
    }
    $verify = PaymentGateway::verifyWithProvider($ref);
    if ($verify['ok'] && $verify['status'] === 'verified') {
        $pdo->prepare(
            'UPDATE tenancy_applications
             SET payment_status = "verified", payment_verified_at = datetime("now"),
                 payment_receipt_note = ?, updated_at = datetime("now")
             WHERE payment_reference = ?'
        )->execute([$verify['message'], $ref]);

        Audit::log('system', null, 'Paystack Gateway', 'payment_verified_provider', 'payment', $ref, $verify);
    }
    json_response($verify);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

Csrf::requireValid();
$input = get_json_input();

$draftToken = Validator::cleanString($input['draft_token'] ?? '', 80);
$method = Validator::cleanString($input['payment_method'] ?? 'Bank Transfer', 40);
$payerEmail = Validator::cleanString($input['payer_email'] ?? '', 160);

$stmt = $pdo->prepare('SELECT * FROM tenancy_applications WHERE draft_token = ? LIMIT 1');
$stmt->execute([$draftToken]);
$app = $stmt->fetch();

if (!$app) {
    json_response(['ok' => false, 'error' => 'Application draft not found.'], 404);
}

if ($app['payment_status'] === 'verified') {
    json_response([
        'ok'             => true,
        'payment_status' => 'verified',
        'reference'      => $app['payment_reference'],
        'provider'       => $app['payment_provider'],
        'notice'         => 'Payment for this application has already been verified.',
    ]);
}

$email = Validator::isValidEmail($payerEmail)
    ? $payerEmail
    : (Validator::isValidEmail((string)$app['tenant_email']) ? (string)$app['tenant_email'] : 'applicant@gidaonline.kano.gov.ng');

$callbackUrl = app_base_url() . '/register-tenancy.php?draft=' . urlencode($draftToken) . '&payment_callback=1';

$init = PaymentGateway::initialize([
    'amount_naira' => (int)$app['total_payable'],
    'email'        => $email,
    'callback_url' => $callbackUrl,
    'tracking_id'  => $app['tracking_id'],
    'property_id'  => $app['property_id'],
]);

if (!$init['ok']) {
    json_response($init, 502);
}

// Store reference with honest pending_verification status
$pdo->prepare(
    'UPDATE tenancy_applications
     SET payment_method = ?, payment_provider = ?, payment_reference = ?,
         payment_status = "pending_verification", payment_receipt_note = ?,
         updated_at = datetime("now")
     WHERE id = ?'
)->execute([
    $method,
    $init['provider'],
    $init['reference'],
    $init['notice'],
    (int)$app['id'],
]);

Audit::log('tenant', (int)$app['id'], $app['tenant_full_name'] ?: 'Draft Applicant', 'payment_initialized', 'tenancy_application', $app['tracking_id'], [
    'reference' => $init['reference'],
    'provider'  => $init['provider'],
    'amount'    => (int)$app['total_payable'],
]);

json_response($init);

<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Audit.php';

/**
 * Genuine Paystack Webhook Endpoint (HMAC-SHA512 verified).
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

if (PAYSTACK_SECRET_KEY === '') {
    json_response(['ok' => false, 'error' => 'Live payment provider secret key is not configured.'], 503);
}

$rawBody = file_get_contents('php://input') ?: '';
$sig = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

if ($sig === '' || !hash_equals(hash_hmac('sha512', $rawBody, PAYSTACK_SECRET_KEY), $sig)) {
    json_response(['ok' => false, 'error' => 'Invalid webhook signature.'], 401);
}

$event = json_decode($rawBody, true);
if (!is_array($event)) {
    json_response(['ok' => false, 'error' => 'Invalid payload.'], 400);
}

if (($event['event'] ?? '') === 'charge.success') {
    $ref = (string)($event['data']['reference'] ?? '');
    $amountKobo = (int)($event['data']['amount'] ?? 0);
    if ($ref !== '') {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, tracking_id, total_payable FROM tenancy_applications WHERE payment_reference = ? LIMIT 1');
        $stmt->execute([$ref]);
        $app = $stmt->fetch();
        if ($app && $amountKobo >= ((int)$app['total_payable'] * 100)) {
            $pdo->prepare(
                'UPDATE tenancy_applications
                 SET payment_status = "verified", payment_verified_at = datetime("now"),
                     payment_receipt_note = "Confirmed via signed Paystack webhook.",
                     status = CASE WHEN status = "pending_payment_verification" THEN "pending_review" ELSE status END,
                     updated_at = datetime("now")
                 WHERE id = ?'
            )->execute([(int)$app['id']]);

            Audit::log('system', null, 'Paystack Webhook', 'payment_webhook_verified', 'tenancy_application', $app['tracking_id'], [
                'reference' => $ref,
                'amount_kobo' => $amountKobo,
            ]);
        }
    }
}

json_response(['ok' => true]);

<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class PaymentGateway
{
    public static function mode(): string
    {
        return PAYMENT_MODE;
    }

    /**
     * Initialize a payment transaction.
     * - When Paystack keys are configured, calls Paystack /transaction/initialize.
     * - Otherwise creates a pending treasury/sandbox invoice reference that MUST be
     *   verified by a real gateway callback or an authorized KSHRA Finance Officer.
     */
    public static function initialize(array $params): array
    {
        $reference = 'PAY-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $amountKobo = (int)$params['amount_naira'] * 100;
        $email = $params['email'];
        $callbackUrl = $params['callback_url'];

        if (PAYMENT_MODE === 'paystack_live') {
            $ch = curl_init('https://api.paystack.co/transaction/initialize');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS     => json_encode([
                    'email'        => $email,
                    'amount'       => $amountKobo,
                    'reference'    => $reference,
                    'callback_url' => $callbackUrl,
                    'metadata'     => [
                        'tracking_id' => $params['tracking_id'] ?? '',
                        'property_id' => $params['property_id'] ?? '',
                    ],
                ]),
            ]);
            $raw = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);

            if ($raw === false) {
                return ['ok' => false, 'error' => 'Payment gateway connection failed: ' . $err];
            }

            $res = json_decode($raw, true);
            if (!empty($res['status']) && !empty($res['data']['authorization_url'])) {
                return [
                    'ok'                => true,
                    'provider'          => 'paystack',
                    'reference'         => $reference,
                    'authorization_url' => $res['data']['authorization_url'],
                    'payment_status'    => 'pending_verification',
                    'requires_redirect' => true,
                    'notice'            => 'Redirecting to Paystack secure checkout.',
                ];
            }
            return ['ok' => false, 'error' => $res['message'] ?? 'Unable to initialize Paystack checkout.'];
        }

        // Sandbox / Treasury Invoice mode — explicitly NOT marked as paid/verified
        return [
            'ok'                => true,
            'provider'          => 'sandbox_treasury',
            'reference'         => $reference,
            'authorization_url' => null,
            'payment_status'    => 'pending_verification',
            'requires_redirect' => false,
            'notice'            => 'Payment invoice generated in Treasury Reconciliation / Sandbox mode. No live card charge occurred; a Finance Officer or configured Paystack webhook must verify receipt before official registration approval.',
        ];
    }

    /**
     * Verify a transaction against Paystack API when live keys are configured.
     */
    public static function verifyWithProvider(string $reference): array
    {
        if (PAYMENT_MODE !== 'paystack_live') {
            return [
                'ok'      => false,
                'status'  => 'pending_verification',
                'message' => 'Live payment provider keys are not configured. Payment remains Pending Verification until verified by a KSHRA Finance Officer.',
            ];
        }

        $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            ],
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'status' => 'pending_verification', 'message' => 'Provider verify error: ' . $err];
        }

        $res = json_decode($raw, true);
        if (!empty($res['status']) && ($res['data']['status'] ?? '') === 'success') {
            return [
                'ok'           => true,
                'status'       => 'verified',
                'amount_naira' => (int)(($res['data']['amount'] ?? 0) / 100),
                'channel'      => (string)($res['data']['channel'] ?? 'paystack'),
                'message'      => 'Payment verified directly with Paystack.',
            ];
        }

        return [
            'ok'      => false,
            'status'  => 'pending_verification',
            'message' => $res['data']['gateway_response'] ?? ($res['message'] ?? 'Payment not yet confirmed by Paystack.'),
        ];
    }
}

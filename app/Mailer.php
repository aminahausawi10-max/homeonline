<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class Mailer
{
    public static function notify(
        string $recipientType,
        ?int $recipientId,
        string $recipientContact,
        string $channel,
        string $subject,
        string $message
    ): void {
        $deliveryStatus = 'logged_sandbox';

        // If running on a server with an outbound mailer configured, attempt PHP mail for email channel
        if ($channel === 'email' && getenv('GIDAONLINE_ENABLE_MAIL') === '1' && filter_var($recipientContact, FILTER_VALIDATE_EMAIL)) {
            $headers = 'From: ' . AUTHORITY_EMAIL . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
            if (@mail($recipientContact, $subject, $message, $headers)) {
                $deliveryStatus = 'sent';
            }
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO notifications (recipient_type, recipient_id, recipient_contact, channel, subject, message, delivery_status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $recipientType,
            $recipientId,
            $recipientContact,
            $channel,
            $subject,
            $message,
            $deliveryStatus,
        ]);
    }
}

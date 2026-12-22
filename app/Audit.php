<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Helpers.php';

final class Audit
{
    public static function log(
        string $actorType,
        ?int $actorId,
        string $actorName,
        string $action,
        string $entityType,
        string|int|null $entityId = null,
        array $details = []
    ): void {
        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO audit_logs (actor_type, actor_id, actor_name, action, entity_type, entity_id, details_json, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $actorType,
                $actorId,
                $actorName,
                $action,
                $entityType,
                $entityId !== null ? (string)$entityId : null,
                json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                client_ip(),
            ]);
        } catch (Throwable $e) {
            error_log('Audit log write failed: ' . $e->getMessage());
        }
    }
}

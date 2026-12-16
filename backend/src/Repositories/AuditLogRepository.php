<?php

declare(strict_types=1);

namespace App\Repositories;

final class AuditLogRepository extends BaseRepository
{
    public function record(int $actorId, string $action, string $entityType, ?int $entityId, array $details, string $ip): void
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, details, ip_address)
             VALUES (:actor_id, :action, :entity_type, :entity_id, :details, :ip)'
        );
        $stmt->execute([
            'actor_id'    => $actorId,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'details'     => json_encode($details, JSON_UNESCAPED_UNICODE),
            'ip'          => $ip,
        ]);
    }

    public function latest(int $limit = 20): array
    {
        $stmt = $this->db()->prepare(
            'SELECT a.id, a.action, a.entity_type, a.entity_id, a.details, a.created_at, u.name AS actor_name
             FROM audit_logs a
             JOIN users u ON u.id = a.actor_id
             ORDER BY a.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn (array $row): array => [
            'id'         => (int) $row['id'],
            'action'     => $row['action'],
            'entityType' => $row['entity_type'],
            'entityId'   => $row['entity_id'] === null ? null : (int) $row['entity_id'],
            'details'    => json_decode((string) $row['details'], true),
            'actorName'  => $row['actor_name'],
            'createdAt'  => $row['created_at'],
        ], $stmt->fetchAll());
    }
}

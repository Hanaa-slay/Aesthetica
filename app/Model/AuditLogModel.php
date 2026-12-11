<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class AuditLogModel
{
    public const ACTIONS = ['auth.login_failed', 'product.soft_deleted', 'product.restored', 'product.permanently_deleted', 'user.role_changed'];
    public function __construct(private SimplePdo $db) {}

    public function record(string $action, ?int $actorId = null, ?int $targetUserId = null, ?string $targetType = null, ?int $targetId = null, ?string $oldRole = null, ?string $newRole = null): void
    {
        if (!in_array($action, self::ACTIONS, true)) throw new \InvalidArgumentException('Action de journal invalide.');
        $this->db->runQuery('INSERT INTO audit_log (action, actor_user_id, target_user_id, target_type, target_id, old_role, new_role, occurred_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$action, $actorId, $targetUserId, $targetType, $targetId, $oldRole, $newRole, date('Y-m-d H:i:s')]);
    }

    /**
     * @param array<string,mixed> $filters
     * @return array<int, array<string,mixed>|\flight\util\Collection>
     */
    public function search(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($filters);
        return $this->db->fetchAll('SELECT l.*, a.nom AS actor_name, t.nom AS target_name FROM audit_log l LEFT JOIN utilisateur a ON a.id = l.actor_user_id LEFT JOIN utilisateur t ON t.id = l.target_user_id' . $where . ' ORDER BY l.occurred_at DESC, l.id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset), $params);
    }
    /** @param array<string,mixed> $filters */
    public function count(array $filters): int
    {
        [$where, $params] = $this->where($filters);
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM audit_log l' . $where, $params);
    }
    /**
     * @param array<string,mixed> $filters
     * @return array{string, array<int, mixed>}
     */
    private function where(array $filters): array
    {
        $parts = []; $params = [];
        if (in_array($filters['action'] ?? '', self::ACTIONS, true)) { $parts[] = 'l.action = ?'; $params[] = $filters['action']; }
        if (isset($filters['user_id']) && ctype_digit((string) $filters['user_id']) && (int) $filters['user_id'] > 0) { $parts[] = '(l.actor_user_id = ? OR l.target_user_id = ?)'; $params[] = (int) $filters['user_id']; $params[] = (int) $filters['user_id']; }
        foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $op) {
            $date = (string) ($filters[$key] ?? '');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $parts[] = 'l.occurred_at ' . $op . ' ?'; $params[] = $date . ($key === 'date_to' ? ' 23:59:59' : ' 00:00:00'); }
        }
        return [$parts === [] ? '' : ' WHERE ' . implode(' AND ', $parts), $params];
    }
}

<?php

namespace app\models;

use PDO;

class AuditLogModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function record(array $entry): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO audit_logs (user_id, actor_email, action, entity_type, entity_id, details, ip_address)
             VALUES (:user_id, :actor_email, :action, :entity_type, :entity_id, :details, :ip_address)'
        );
        $statement->execute([
            'user_id' => $entry['user_id'] ?? null,
            'actor_email' => $entry['actor_email'] ?? null,
            'action' => $entry['action'],
            'entity_type' => $entry['entity_type'] ?? null,
            'entity_id' => $entry['entity_id'] ?? null,
            'details' => $entry['details'] ?? null,
            'ip_address' => $entry['ip_address'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function search(array $filters = [], int $limit = 15, int $offset = 0): array
    {
        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);
        [$where, $params] = $this->buildWhere($filters);

        $statement = $this->db->prepare(
            "SELECT a.*, u.full_name AS user_name
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE {$where}
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT {$limit} OFFSET {$offset}"
        );
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countSearch(array $filters = []): int
    {
        [$where, $params] = $this->buildWhere($filters);
        $statement = $this->db->prepare("SELECT COUNT(*) FROM audit_logs a WHERE {$where}");
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    private function buildWhere(array $filters): array
    {
        $where = ['1 = 1'];
        $params = [];

        $action = trim((string) ($filters['action'] ?? ''));
        if ($action !== '') {
            $where[] = 'a.action = :action';
            $params['action'] = $action;
        }

        $userId = filter_var($filters['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId !== false && $userId > 0) {
            $where[] = 'a.user_id = :user_id';
            $params['user_id'] = (int) $userId;
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $where[] = 'date(a.created_at) >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $where[] = 'date(a.created_at) <= :date_to';
            $params['date_to'] = $dateTo;
        }

        return [implode(' AND ', $where), $params];
    }
}

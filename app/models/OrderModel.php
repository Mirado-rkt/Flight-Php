<?php

namespace app\models;

use PDO;

class OrderModel extends BaseModel
{
    protected string $table = 'orders';
    protected array $fillable = ['user_id', 'member_id', 'status', 'total_amount', 'notes', 'ordered_at'];
    protected bool $usesSoftDeletes = true;

    /**
     * Liste des commandes avec client, propriétaire, filtres, tri serveur et pagination.
     */
    public function listWithDetails(
        ?int $userId = null,
        array $filters = [],
        string $sort = 'ordered_at',
        string $dir = 'desc',
        int $limit = 10,
        int $offset = 0
    ): array {
        $limit = max(1, min($limit, 500));
        $offset = max(0, $offset);

        $sortMap = [
            'id' => 'o.id',
            'ordered_at' => 'o.ordered_at',
            'client' => 'm.last_name',
            'total_amount' => 'o.total_amount',
            'status' => 'o.status',
        ];
        $orderColumn = $sortMap[$sort] ?? 'o.ordered_at';
        $direction = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';

        [$where, $params] = $this->buildFilterWhere($userId, $filters);

        $statement = $this->db->prepare(
            "SELECT o.*, u.full_name AS user_name,
                    m.first_name, m.last_name,
                    COUNT(ol.id) AS line_count
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN members m ON m.id = o.member_id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE {$where}
             GROUP BY o.id
             ORDER BY {$orderColumn} {$direction}, o.id DESC
             LIMIT {$limit} OFFSET {$offset}"
        );
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countWithDetails(?int $userId = null, array $filters = []): int
    {
        [$where, $params] = $this->buildFilterWhere($userId, $filters);
        $statement = $this->db->prepare(
            "SELECT COUNT(*)
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN members m ON m.id = o.member_id
             WHERE {$where}"
        );
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    private function buildFilterWhere(?int $userId, array $filters): array
    {
        $where = ['o.deleted_at IS NULL'];
        $params = [];

        if ($userId !== null) {
            $where[] = 'o.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(CAST(o.id AS TEXT) LIKE :q_id OR m.first_name LIKE :q_first OR m.last_name LIKE :q_last OR u.full_name LIKE :q_user OR COALESCE(o.notes, \'\') LIKE :q_notes)';
            $params['q_id'] = $like;
            $params['q_first'] = $like;
            $params['q_last'] = $like;
            $params['q_user'] = $like;
            $params['q_notes'] = $like;
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['envoyee', 'traitee', 'annulee'], true)) {
            $where[] = 'o.status = :status';
            $params['status'] = $status;
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $where[] = 'o.ordered_at >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $where[] = 'o.ordered_at <= :date_to';
            $params['date_to'] = $dateTo;
        }

        return [implode(' AND ', $where), $params];
    }

    /** Détail d'une commande avec le client et l'utilisateur associé. */
    public function findDetail(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT o.*, u.full_name AS user_name, u.email AS user_email,
                    m.first_name, m.last_name, m.email AS member_email, m.phone AS member_phone
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN members m ON m.id = o.member_id
             WHERE o.id = :id AND o.deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /** Retourne la commande envoyée la plus récente d'un utilisateur, s'il existe. */
    public function findLatestDraftForUser(int $userId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT * FROM orders
             WHERE user_id = :user_id AND status = 'envoyee' AND deleted_at IS NULL
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /** Recalcule et enregistre le total de la commande à partir de ses lignes. */
    public function recalculateTotal(int $orderId): float
    {
        $statement = $this->db->prepare(
            'SELECT COALESCE(SUM(line_total), 0) FROM order_lines WHERE order_id = :order_id'
        );
        $statement->execute(['order_id' => $orderId]);
        $total = (float) $statement->fetchColumn();

        $update = $this->db->prepare(
            'UPDATE orders SET total_amount = :total, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $update->execute(['total' => $total, 'id' => $orderId]);

        return $total;
    }
}

<?php

namespace app\models;

use PDO;

class OrderModel extends BaseModel
{
    protected string $table = 'orders';
    protected array $fillable = ['user_id', 'member_id', 'status', 'total_amount', 'notes', 'ordered_at'];
    protected bool $usesSoftDeletes = true;

    /**
     * Liste des commandes avec client, propriétaire et nombre de lignes.
     * Si $userId est fourni, filtre sur les commandes de cet utilisateur.
     */
    public function listWithDetails(?int $userId = null): array
    {
        $where = 'o.deleted_at IS NULL';
        $params = [];
        if ($userId !== null) {
            $where .= ' AND o.user_id = :user_id';
            $params['user_id'] = $userId;
        }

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
             ORDER BY o.ordered_at DESC, o.id DESC"
        );
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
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

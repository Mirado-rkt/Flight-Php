<?php

namespace app\models;

use PDO;

class OrderStatusHistoryModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function record(int $orderId, string $oldStatus, string $newStatus, int $userId): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, user_id)
             VALUES (:order_id, :old_status, :new_status, :user_id)'
        );
        $statement->execute([
            'order_id' => $orderId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'user_id' => $userId,
        ]);
    }

    public function forOrder(int $orderId): array
    {
        $statement = $this->db->prepare(
            'SELECT h.old_status, h.new_status, h.created_at, u.full_name AS user_name
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = :order_id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $statement->execute(['order_id' => $orderId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

<?php

namespace app\models;

use PDO;

class DashboardModel
{
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    public function ordersToday(string $today): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND ordered_at = :today');
        $statement->execute(['today' => $today]);
        return (int) $statement->fetchColumn();
    }

    public function periodMetrics(string $from, string $to): array
    {
        $statement = $this->db->prepare(
            "SELECT COALESCE(SUM(CASE WHEN status = 'traitee' THEN total_amount ELSE 0 END), 0) AS revenue,
                    COUNT(CASE WHEN status = 'envoyee' THEN 1 END) AS pending_orders,
                    COUNT(CASE WHEN status = 'traitee' THEN 1 END) AS processed_orders
             FROM orders WHERE deleted_at IS NULL AND ordered_at >= :date_from AND ordered_at <= :date_to"
        );
        $statement->execute(['date_from' => $from, 'date_to' => $to]);
        $metrics = $statement->fetch(PDO::FETCH_ASSOC);
        return ['revenue' => (float) $metrics['revenue'], 'pending_orders' => (int) $metrics['pending_orders'], 'processed_orders' => (int) $metrics['processed_orders']];
    }

    public function dailyRevenue(string $from, string $to): array
    {
        $statement = $this->db->prepare(
            "SELECT ordered_at AS day, SUM(total_amount) AS revenue FROM orders
             WHERE deleted_at IS NULL AND status = 'traitee' AND ordered_at >= :date_from AND ordered_at <= :date_to
             GROUP BY ordered_at ORDER BY ordered_at"
        );
        $statement->execute(['date_from' => $from, 'date_to' => $to]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

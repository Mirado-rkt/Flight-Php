<?php

namespace app\models;

use PDO;

class DashboardModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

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
                    COUNT(CASE WHEN status = 'traitee' THEN 1 END) AS processed_orders,
                    COUNT(CASE WHEN status = 'annulee' THEN 1 END) AS cancelled_orders
             FROM orders
             WHERE deleted_at IS NULL AND ordered_at >= :date_from AND ordered_at <= :date_to"
        );
        $statement->execute(['date_from' => $from, 'date_to' => $to]);
        $metrics = $statement->fetch(PDO::FETCH_ASSOC);

        $processed = (int) $metrics['processed_orders'];
        $revenue = (float) $metrics['revenue'];

        return [
            'revenue' => $revenue,
            'pending_orders' => (int) $metrics['pending_orders'],
            'processed_orders' => $processed,
            'cancelled_orders' => (int) $metrics['cancelled_orders'],
            'average_order' => $processed > 0 ? round($revenue / $processed, 0) : 0.0,
        ];
    }

    public function dailyRevenue(string $from, string $to): array
    {
        $statement = $this->db->prepare(
            "SELECT ordered_at AS day, SUM(total_amount) AS revenue, COUNT(*) AS order_count
             FROM orders
             WHERE deleted_at IS NULL AND status = 'traitee' AND ordered_at >= :date_from AND ordered_at <= :date_to
             GROUP BY ordered_at
             ORDER BY ordered_at"
        );
        $statement->execute(['date_from' => $from, 'date_to' => $to]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Top 5 des livres les plus vendus (commandes traitées) sur la période. */
    public function topBooks(string $from, string $to, int $limit = 5): array
    {
        $limit = max(1, min($limit, 20));
        $statement = $this->db->prepare(
            "SELECT b.id, b.title, b.author,
                    SUM(ol.quantity) AS total_qty,
                    SUM(ol.line_total) AS total_sales
             FROM order_lines ol
             JOIN orders o ON o.id = ol.order_id
             JOIN books b ON b.id = ol.book_id
             WHERE o.deleted_at IS NULL
               AND o.status = 'traitee'
               AND o.ordered_at >= :date_from
               AND o.ordered_at <= :date_to
             GROUP BY b.id
             ORDER BY total_qty DESC, total_sales DESC
             LIMIT {$limit}"
        );
        $statement->execute(['date_from' => $from, 'date_to' => $to]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Livres actifs en rupture ou en stock faible (<= $threshold). */
    public function lowStockBooks(int $threshold = 5, int $limit = 8): array
    {
        $limit = max(1, min($limit, 50));
        $statement = $this->db->prepare(
            "SELECT b.id, b.title, b.author, b.stock, c.name AS category_name
             FROM books b
             JOIN categories c ON c.id = b.category_id
             WHERE b.deleted_at IS NULL AND b.stock <= :threshold
             ORDER BY b.stock ASC, b.title ASC
             LIMIT {$limit}"
        );
        $statement->execute(['threshold' => $threshold]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lowStockCount(int $threshold = 5): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM books b JOIN categories c ON c.id = b.category_id AND c.deleted_at IS NULL WHERE b.deleted_at IS NULL AND b.stock <= :threshold');
        $statement->execute(['threshold' => $threshold]);
        return (int) $statement->fetchColumn();
    }

    public function overdueOrdersCount(int $days = 7): int
    {
        $statement = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = 'envoyee' AND ordered_at <= date('now', :age)");
        $statement->execute(['age' => '-' . max(1, $days) . ' days']);
        return (int) $statement->fetchColumn();
    }

    /** Dernières commandes envoyées en attente de validation. */
    public function recentPendingOrders(int $limit = 5): array
    {
        $limit = max(1, min($limit, 20));
        return $this->db->query(
            "SELECT o.id, o.ordered_at, o.total_amount,
                    m.first_name, m.last_name,
                    COUNT(ol.id) AS line_count
             FROM orders o
             JOIN members m ON m.id = o.member_id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.deleted_at IS NULL AND o.status = 'envoyee'
             GROUP BY o.id
             ORDER BY o.ordered_at DESC, o.id DESC
             LIMIT {$limit}"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Compteurs généraux du catalogue et des comptes. */
    public function entityCounts(): array
    {
        return [
            'books' => (int) $this->db->query('SELECT COUNT(*) FROM books WHERE deleted_at IS NULL')->fetchColumn(),
            'categories' => (int) $this->db->query('SELECT COUNT(*) FROM categories WHERE deleted_at IS NULL')->fetchColumn(),
            'members' => (int) $this->db->query('SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND is_active = 1')->fetchColumn(),
            'users' => (int) $this->db->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn(),
        ];
    }
}

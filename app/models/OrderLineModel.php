<?php

namespace app\models;

use PDO;

class OrderLineModel extends BaseModel
{
    protected string $table = 'order_lines';
    protected array $fillable = ['order_id', 'book_id', 'quantity', 'unit_price', 'line_total'];

    /** Lignes d'une commande avec les informations du livre. */
    public function forOrder(int $orderId): array
    {
        $statement = $this->db->prepare(
            'SELECT ol.*, b.title, b.author, b.stock, b.deleted_at AS book_deleted_at
             FROM order_lines ol
             JOIN books b ON b.id = ol.book_id
             WHERE ol.order_id = :order_id
             ORDER BY b.title'
        );
        $statement->execute(['order_id' => $orderId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Recherche une ligne existante pour un livre donné dans une commande. */
    public function findByOrderAndBook(int $orderId, int $bookId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM order_lines WHERE order_id = :order_id AND book_id = :book_id LIMIT 1'
        );
        $statement->execute(['order_id' => $orderId, 'book_id' => $bookId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }
}

<?php

namespace app\models;

use PDO;

class CopyModel extends BaseModel
{
    protected string $table = 'copies';
    protected array $fillable = ['book_id', 'inventory_code', 'status'];

    /** Exemplaires disponibles pour un titre donné. */
    public function availableForBook(int $bookId): array
    {
        $statement = $this->db->prepare(
            "SELECT * FROM copies WHERE book_id = :book_id AND status = 'disponible' ORDER BY inventory_code"
        );
        $statement->execute(['book_id' => $bookId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Tous les exemplaires disponibles avec le titre et l'auteur du livre. */
    public function allAvailableWithBook(): array
    {
        return $this->db->query(
            "SELECT cp.id, cp.book_id, cp.inventory_code, b.title, b.author
             FROM copies cp
             JOIN books b ON b.id = cp.book_id AND b.deleted_at IS NULL
             WHERE cp.status = 'disponible'
             ORDER BY b.title, cp.inventory_code"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Retourne les exemplaires disponibles correspondant aux identifiants fournis. */
    public function findAvailableByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $statement = $this->db->prepare(
            "SELECT cp.*
             FROM copies cp
             JOIN books b ON b.id = cp.book_id AND b.deleted_at IS NULL
             WHERE cp.id IN ({$placeholders}) AND cp.status = 'disponible'"
        );
        $statement->execute(array_values($ids));

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Passe le statut des exemplaires donnés à 'emprunte'. */
    public function markAsBorrowed(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $statement = $this->db->prepare(
            "UPDATE copies SET status = 'emprunte' WHERE id IN ({$placeholders}) AND status = 'disponible'"
        );
        $statement->execute(array_values($ids));
    }
}

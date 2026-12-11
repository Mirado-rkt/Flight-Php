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

    public function countsForBook(int $bookId): array
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'disponible' THEN 1 ELSE 0 END) AS available
             FROM copies WHERE book_id = :book_id"
        );
        $statement->execute(['book_id' => $bookId]);
        $counts = $statement->fetch(PDO::FETCH_ASSOC);
        return ['total' => (int) $counts['total'], 'available' => (int) $counts['available']];
    }

    /** Définit le total en ajoutant des codes neufs ou en retirant les disponibles uniquement. */
    public function setTotalForBook(int $bookId, int $target): void
    {
        $counts = $this->countsForBook($bookId);
        if ($target < $counts['total'] - $counts['available']) {
            throw new \DomainException('La réduction ne peut pas retirer les exemplaires empruntés, en maintenance ou perdus.');
        }
        $difference = $target - $counts['total'];
        if ($difference < 0) {
            $remove = $this->db->prepare(
                "DELETE FROM copies WHERE id IN (SELECT id FROM copies WHERE book_id = :book_id AND status = 'disponible' ORDER BY id DESC LIMIT :amount)"
            );
            $remove->bindValue(':book_id', $bookId, PDO::PARAM_INT);
            $remove->bindValue(':amount', -$difference, PDO::PARAM_INT);
            $remove->execute();
            return;
        }

        if ($difference === 0) { return; }
        $next = (int) $this->db->query(
            "SELECT COALESCE(MAX(CAST(substr(inventory_code, " . (strlen('LIV-' . $bookId . '-') + 1) . ") AS INTEGER)), 0) FROM copies WHERE book_id = " . (int) $bookId
        )->fetchColumn() + 1;
        $insert = $this->db->prepare('INSERT INTO copies (book_id, inventory_code, status) VALUES (:book_id, :code, \'disponible\')');
        for ($i = 0; $i < $difference; $i++) {
            $insert->execute(['book_id' => $bookId, 'code' => 'LIV-' . $bookId . '-' . str_pad((string) ($next + $i), 4, '0', STR_PAD_LEFT)]);
        }
    }
}

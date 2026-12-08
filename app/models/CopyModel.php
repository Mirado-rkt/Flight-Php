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
}

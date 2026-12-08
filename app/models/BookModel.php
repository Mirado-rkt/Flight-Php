<?php

namespace app\models;

use PDO;

class BookModel extends BaseModel
{
    protected string $table = 'books';
    protected array $fillable = ['category_id', 'title', 'author', 'isbn', 'publisher', 'published_year', 'description'];
    protected bool $usesSoftDeletes = true;

    /** Catalogue avec catégorie et nombre d'exemplaires disponibles. */
    public function catalogue(string $term = '', int $limit = 10, int $offset = 0): array
    {
        $limit = max(1, min($limit, 500));
        $offset = max(0, $offset);
        $statement = $this->db->prepare(
            'SELECT b.*, c.name AS category_name,
                    SUM(CASE WHEN cp.status = \'disponible\' THEN 1 ELSE 0 END) AS available_copies
             FROM books b
             JOIN categories c ON c.id = b.category_id AND c.deleted_at IS NULL
             LEFT JOIN copies cp ON cp.book_id = b.id
             WHERE b.deleted_at IS NULL
               AND (b.title LIKE :title OR b.author LIKE :author OR b.isbn LIKE :isbn)
             GROUP BY b.id
             ORDER BY b.title LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $like = '%' . $term . '%';
        $statement->execute(['title' => $like, 'author' => $like, 'isbn' => $like]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countInCatalogue(string $term = ''): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*)
             FROM books b
             JOIN categories c ON c.id = b.category_id AND c.deleted_at IS NULL
             WHERE b.deleted_at IS NULL
               AND (b.title LIKE :title OR b.author LIKE :author OR b.isbn LIKE :isbn)'
        );
        $like = '%' . $term . '%';
        $statement->execute(['title' => $like, 'author' => $like, 'isbn' => $like]);

        return (int) $statement->fetchColumn();
    }
}

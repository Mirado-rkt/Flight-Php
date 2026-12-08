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

    /** Fiche du livre avec sa catégorie, y compris si celle-ci a été archivée. */
    public function findDetail(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT b.*, c.name AS category_name
             FROM books b LEFT JOIN categories c ON c.id = b.category_id
             WHERE b.id = :id AND b.deleted_at IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $book = $statement->fetch(PDO::FETCH_ASSOC);

        return $book === false ? null : $book;
    }

    /** Historique des emprunts des exemplaires associés à ce titre. */
    public function loanHistory(int $bookId): array
    {
        $statement = $this->db->prepare(
            'SELECT l.id AS loan_id, l.borrowed_at, l.due_at, l.status AS loan_status,
                    ll.returned_at, ll.return_condition, cp.inventory_code,
                    m.first_name, m.last_name
             FROM copies cp
             JOIN loan_lines ll ON ll.copy_id = cp.id
             JOIN loans l ON l.id = ll.loan_id
             JOIN members m ON m.id = l.member_id
             WHERE cp.book_id = :book_id
             ORDER BY l.borrowed_at DESC, l.id DESC'
        );
        $statement->execute(['book_id' => $bookId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Exemplaires et disponibilité affichés dans la fiche du livre. */
    public function copiesForDetail(int $bookId): array
    {
        $statement = $this->db->prepare(
            'SELECT cp.*, CASE WHEN cp.status = \'disponible\' THEN 1 ELSE 0 END AS is_available
             FROM copies cp WHERE cp.book_id = :book_id ORDER BY cp.inventory_code'
        );
        $statement->execute(['book_id' => $bookId]);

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

    /** Recherche un livre par ISBN exact (insensible à la casse). */
    public function findByIsbn(string $isbn, ?int $exceptId = null): ?array
    {
        $sql = 'SELECT * FROM books WHERE isbn = :isbn COLLATE NOCASE';
        $parameters = ['isbn' => trim($isbn)];
        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
            $parameters['except_id'] = $exceptId;
        }
        $statement = $this->db->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }
}
<?php

namespace app\models;

use PDO;

class BookModel extends BaseModel
{
    protected string $table = 'books';
    protected array $fillable = ['category_id', 'title', 'author', 'isbn', 'publisher', 'published_year', 'price', 'stock', 'description'];
    protected bool $usesSoftDeletes = true;

    /** Catalogue avec catégorie, prix, stock, filtre catégorie et tri serveur. */
    public function catalogue(
        string $term = '',
        ?int $categoryId = null,
        string $sort = 'title',
        string $dir = 'asc',
        int $limit = 10,
        int $offset = 0,
        ?int $stockMax = null
    ): array {
        $limit = max(1, min($limit, 500));
        $offset = max(0, $offset);

        $sortMap = [
            'title' => 'b.title',
            'author' => 'b.author',
            'category' => 'c.name',
            'price' => 'b.price',
            'stock' => 'b.stock',
        ];
        $orderColumn = $sortMap[$sort] ?? 'b.title';
        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $where = 'b.deleted_at IS NULL AND (b.title LIKE :title OR b.author LIKE :author OR b.isbn LIKE :isbn)';
        $params = [
            'title' => '%' . $term . '%',
            'author' => '%' . $term . '%',
            'isbn' => '%' . $term . '%',
        ];
        if ($categoryId !== null && $categoryId > 0) {
            $where .= ' AND b.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($stockMax !== null) { $where .= ' AND b.stock <= :stock_max'; $params['stock_max'] = $stockMax; }

        $statement = $this->db->prepare(
            "SELECT b.*, c.name AS category_name
             FROM books b
             JOIN categories c ON c.id = b.category_id AND c.deleted_at IS NULL
             WHERE {$where}
             ORDER BY {$orderColumn} {$direction}, b.id ASC
             LIMIT {$limit} OFFSET {$offset}"
        );
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Liste des livres actifs disponibles pour passer commande. */
    public function allAvailableForOrder(): array
    {
        return $this->db->query(
            'SELECT b.*, c.name AS category_name
             FROM books b
             JOIN categories c ON c.id = b.category_id AND c.deleted_at IS NULL
             WHERE b.deleted_at IS NULL
             ORDER BY b.title'
        )->fetchAll(PDO::FETCH_ASSOC);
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

    /** Historique des commandes associées à ce livre. */
    public function orderHistory(int $bookId): array
    {
        $statement = $this->db->prepare(
            'SELECT o.id AS order_id, o.ordered_at, o.status AS order_status,
                    ol.quantity, ol.unit_price, ol.line_total,
                    m.first_name, m.last_name
             FROM order_lines ol
             JOIN orders o ON o.id = ol.order_id AND o.deleted_at IS NULL
             JOIN members m ON m.id = o.member_id
             WHERE ol.book_id = :book_id
             ORDER BY o.ordered_at DESC, o.id DESC'
        );
        $statement->execute(['book_id' => $bookId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Décrémente le stock d'un livre de façon atomique si le stock est suffisant. */
    public function decrementStock(int $bookId, int $quantity): bool
    {
        $statement = $this->db->prepare(
            'UPDATE books SET stock = stock - :qty WHERE id = :id AND deleted_at IS NULL AND stock >= :min_qty'
        );
        $statement->execute(['qty' => $quantity, 'id' => $bookId, 'min_qty' => $quantity]);

        return $statement->rowCount() > 0;
    }

    /** Restaure le stock d'un livre (ex. annulation d'une commande validée). */
    public function incrementStock(int $bookId, int $quantity): void
    {
        $statement = $this->db->prepare(
            'UPDATE books SET stock = stock + :qty WHERE id = :id'
        );
        $statement->execute(['qty' => $quantity, 'id' => $bookId]);
    }

    public function countInCatalogue(string $term = '', ?int $categoryId = null, ?int $stockMax = null): int
    {
        $where = 'b.deleted_at IS NULL AND (b.title LIKE :title OR b.author LIKE :author OR b.isbn LIKE :isbn)';
        $params = [
            'title' => '%' . $term . '%',
            'author' => '%' . $term . '%',
            'isbn' => '%' . $term . '%',
        ];
        if ($categoryId !== null && $categoryId > 0) {
            $where .= ' AND b.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($stockMax !== null) { $where .= ' AND b.stock <= :stock_max'; $params['stock_max'] = $stockMax; }

        $statement = $this->db->prepare(
            "SELECT COUNT(*)
             FROM books b
             JOIN categories c ON c.id = b.category_id AND c.deleted_at IS NULL
             WHERE {$where}"
        );
        $statement->execute($params);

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

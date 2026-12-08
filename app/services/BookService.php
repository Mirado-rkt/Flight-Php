<?php

namespace app\services;

use app\models\BookModel;

class BookService
{
    private BookModel $books;
    private int $pageSize;

    public function __construct(BookModel $books, int $pageSize = 10)
    {
        $this->books = $books;
        $this->pageSize = max(1, min($pageSize, 50));
    }

    /** Prépare les livres, le nombre de pages et l'état de pagination. */
    public function listBooks(string $search = '', int $page = 1): array
    {
        $search = trim($search);
        $total = $this->books->countInCatalogue($search);
        $totalPages = max(1, (int) ceil($total / $this->pageSize));
        $page = max(1, min($page, $totalPages));

        return [
            'items' => $this->books->catalogue($search, $this->pageSize, ($page - 1) * $this->pageSize),
            'search' => $search,
            'page' => $page,
            'pageSize' => $this->pageSize,
            'total' => $total,
            'totalPages' => $totalPages,
        ];
    }
}

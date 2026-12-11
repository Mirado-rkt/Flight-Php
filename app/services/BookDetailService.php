<?php

namespace app\services;

use app\models\BookModel;

/** Assemble les données nécessaires à la fiche détaillée d'un livre. */
class BookDetailService
{
    private BookModel $books;

    public function __construct(BookModel $books)
    {
        $this->books = $books;
    }

    public function get(int $id): ?array
    {
        $book = $this->books->findDetail($id);
        if ($book === null) {
            return null;
        }

        $book['order_history'] = $this->books->orderHistory($id);

        return $book;
    }
}

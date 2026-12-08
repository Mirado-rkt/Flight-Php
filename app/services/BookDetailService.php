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

        $book['copies'] = $this->books->copiesForDetail($id);
        $book['loan_history'] = $this->books->loanHistory($id);
        $book['copy_count'] = count($book['copies']);
        $book['available_count'] = count(array_filter($book['copies'], static function (array $copy): bool {
            return (int) $copy['is_available'] === 1;
        }));

        return $book;
    }
}

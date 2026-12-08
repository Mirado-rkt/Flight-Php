<?php

namespace app\controllers;

use app\models\BookModel;
use app\services\BookDetailService;
use Flight;

class BookController
{
    public function show(string $id): void
    {
        $book = (new BookDetailService(new BookModel(Flight::db())))->get((int) $id);
        if ($book === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'Le livre demandé est introuvable.']);
            return;
        }

        Flight::render('books/show', ['book' => $book]);
    }
}

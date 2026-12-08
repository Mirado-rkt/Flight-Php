<?php

namespace app\controllers;

use app\models\BookModel;
use app\services\BookDetailService;
use app\services\BookService;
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
    
    public function index(): void
    {
        $request = Flight::request();
        $search = $request->query->q;
        $page = filter_var($request->query->page, FILTER_VALIDATE_INT);

        $service = new BookService(new BookModel(Flight::db()));
        $data = $service->listBooks(
            is_string($search) ? $search : '',
            $page !== false && $page !== null ? $page : 1
        );

        Flight::render('books/index', $data);
    }
    }
}

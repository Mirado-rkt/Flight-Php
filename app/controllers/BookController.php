<?php

namespace app\controllers;

use app\models\BookModel;
use app\services\BookService;
use Flight;

class BookController
{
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

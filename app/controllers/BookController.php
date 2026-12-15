<?php

namespace app\controllers;

use app\models\BookModel;
use app\models\CategoryModel;
use app\services\AuditService;
use app\services\BookDetailService;
use app\services\BookService;
use app\services\CsrfService;
use app\services\Flash;
use Flight;

class BookController
{
    public function create(): void
    {
        Flight::render('books/create', [
            'categories' => (new CategoryModel(Flight::db()))->allActive(),
            'data' => [],
            'errors' => [],
            'success' => Flash::pull('success'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function store(): void
    {
        if (!$this->validateCsrf()) { return; }
        $service = new BookService(
            new BookModel(Flight::db()),
            10,
            new CategoryModel(Flight::db())
        );
        $result = $service->create($_POST);

        if ($result['errors'] === []) {
            Flash::set('success', 'Le livre a été créé avec succès.');
            Flight::redirect('/livres/nouveau');
            return;
        }

        Flight::response()->status(422);
        Flight::render('books/create', [
            'categories' => (new CategoryModel(Flight::db()))->allActive(),
            'data' => $result['data'],
            'errors' => $result['errors'],
            'success' => null,
            'csrf' => CsrfService::token(),
        ]);
    }

    public function edit(string $id): void
    {
        $db = Flight::db();
        $book = (new BookModel($db))->findById((int) $id);
        if ($book === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'Le livre demandé est introuvable.']);
            return;
        }

        Flight::render('books/edit', [
            'book' => $book,
            'categories' => (new CategoryModel($db))->allActive(),
            'data' => $book,
            'errors' => [],
            'success' => Flash::pull('success'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function update(string $id): void
    {
        if (!$this->validateCsrf()) { return; }
        $id = (int) $id;
        $db = Flight::db();
        $books = new BookModel($db);
        $book = $books->findById($id);
        if ($book === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'Le livre demandé est introuvable.']);
            return;
        }

        $result = (new BookService($books, 10, new CategoryModel($db)))->update($id, $_POST);
        if ($result['errors'] === []) {
            Flash::set('success', 'Les modifications du livre ont été enregistrées.');
            Flight::redirect('/livres/' . $id . '/modifier');
            return;
        }

        Flight::response()->status(422);
        Flight::render('books/edit', [
            'book' => $book,
            'categories' => (new CategoryModel($db))->allActive(),
            'data' => $result['data'],
            'errors' => $result['errors'],
            'success' => null,
            'csrf' => CsrfService::token(),
        ]);
    }

    public function delete(string $id): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $id = (int) $id;
        $service = new BookService(new BookModel(Flight::db()));
        if (!$service->delete($id)) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'Le livre demandé est introuvable.']);
            return;
        }

        AuditService::recordFromSession(Flight::db(), 'soft_delete', 'book', $id, 'Archivage du livre #' . $id);
        Flash::set('success', 'Le livre a été archivé.');
        Flight::redirect('/books');
    }

    public function show(string $id): void
    {
        $book = (new BookDetailService(new BookModel(Flight::db())))->get((int)$id);
        if ($book === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'Le livre demandé est introuvable.']);
            return;
        }

        Flight::render('books/show', [
            'book' => $book,
            'success' => Flash::pull('success'),
            'error' => Flash::pull('error'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function index(): void
    {
        $request = Flight::request();
        $search = $request->query->q;
        $page = filter_var($request->query->page, FILTER_VALIDATE_INT);
        $categoryId = filter_var($request->query->category_id, FILTER_VALIDATE_INT);
        $sort = $request->query->sort;
        $dir = $request->query->dir;
        $stockMax = filter_var($request->query->stock_max, FILTER_VALIDATE_INT);

        $db = Flight::db();
        $service = new BookService(new BookModel($db));
        $data = $service->listBooks(
            is_string($search) ? $search : '',
            $page !== false && $page !== null ? $page : 1,
            $categoryId !== false && $categoryId !== null ? (int) $categoryId : null,
            is_string($sort) ? $sort : 'title',
            is_string($dir) ? $dir : 'asc',
            $stockMax !== false && $stockMax !== null && $stockMax >= 0 ? (int) $stockMax : null
        );
        $data['categories'] = (new CategoryModel($db))->allActive();
        $data['success'] = Flash::pull('success');

        Flight::render('books/index', $data);
    }

    private function validateCsrf(): bool
    {
        if (CsrfService::isValid($_POST['_csrf'] ?? null)) { return true; }
        Flight::response()->status(403);
        Flight::render('errors/403');
        return false;
    }
}

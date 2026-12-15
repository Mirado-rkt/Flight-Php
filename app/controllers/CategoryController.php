<?php

namespace app\controllers;

use app\models\CategoryModel;
use app\services\AuditService;
use app\services\CategoryService;
use app\services\Flash;
use app\services\CsrfService;
use Flight;

class CategoryController
{
    public function index(): void
    {
        $categories = (new CategoryModel(Flight::db()))->allActiveWithBookCount();
        Flight::render('categories/index', [
            'categories' => $categories,
            'success' => Flash::pull('success'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function create(): void
    {
        Flight::render('categories/create', [
            'data' => [],
            'errors' => [],
            'success' => Flash::pull('success'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function store(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }
        $result = (new CategoryService(new CategoryModel(Flight::db())))->create($_POST);
        if ($result['errors'] === []) {
            Flash::set('success', 'La catégorie a été créée avec succès.');
            Flight::redirect('/categories/nouvelle');
            return;
        }

        Flight::response()->status(422);
        Flight::render('categories/create', [
            'data' => $result['data'],
            'errors' => $result['errors'],
            'success' => null,
            'csrf' => CsrfService::token(),
        ]);
    }

    public function delete(string $id): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        if (!(new CategoryService(new CategoryModel(Flight::db())))->delete((int) $id)) {
            Flight::response()->status(404); Flight::render('errors/404'); return;
        }
        AuditService::recordFromSession(Flight::db(), 'soft_delete', 'category', (int) $id, 'Archivage de la catégorie #' . (int) $id);
        Flash::set('success', 'La catégorie a été archivée.');
        Flight::redirect('/categories');
    }
}

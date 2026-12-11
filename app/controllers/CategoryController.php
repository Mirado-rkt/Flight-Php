<?php

namespace app\controllers;

use app\models\CategoryModel;
use app\services\CategoryService;
use app\services\Flash;
use Flight;

class CategoryController
{
    public function index(): void
    {
        $categories = (new CategoryModel(Flight::db()))->allActiveWithBookCount();
        Flight::render('categories/index', [
            'categories' => $categories,
            'success' => Flash::pull('success'),
        ]);
    }

    public function create(): void
    {
        Flight::render('categories/create', [
            'data' => [],
            'errors' => [],
            'success' => Flash::pull('success'),
        ]);
    }

    public function store(): void
    {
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
        ]);
    }
}

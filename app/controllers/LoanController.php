<?php

namespace app\controllers;

use app\models\CopyModel;
use app\models\LoanLineModel;
use app\models\LoanModel;
use app\models\MemberModel;
use app\models\UserModel;
use app\services\Flash;
use app\services\LoanService;
use Flight;

class LoanController
{
    public function create(): void
    {
        Flight::render('loans/create', $this->formData([], [], Flash::pull('success')));
    }

    public function store(): void
    {
        $db = Flight::db();
        $result = (new LoanService(
            $db,
            new LoanModel($db),
            new LoanLineModel($db),
            new CopyModel($db),
            new MemberModel($db),
            new UserModel($db)
        ))->create($_POST);

        if ($result['errors'] === []) {
            Flash::set('success', 'L’emprunt a été créé avec succès.');
            Flight::redirect('/emprunts/nouveau');
            return;
        }

        Flight::response()->status(422);
        Flight::render('loans/create', $this->formData($result['data'], $result['errors'], null));
    }

    private function formData(array $data, array $errors, ?string $success): array
    {
        $db = Flight::db();

        return [
            'members' => (new MemberModel($db))->allActive(),
            'users' => (new UserModel($db))->allActive(),
            'copies' => (new CopyModel($db))->allAvailableWithBook(),
            'data' => $data,
            'errors' => $errors,
            'success' => $success,
        ];
    }
}

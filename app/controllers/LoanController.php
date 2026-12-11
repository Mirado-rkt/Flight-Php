<?php

namespace app\controllers;

use app\models\LoanLineModel;
use app\models\LoanModel;
use app\services\LoanDetailService;
use app\models\CopyModel;
use app\models\MemberModel;
use app\models\UserModel;
use app\services\Flash;
use app\services\CsrfService;
use app\services\LoanService;
use Flight;

class LoanController
{
    public function show(string $id): void
    {
        $service = new LoanDetailService(
            new LoanModel(Flight::db()),
            new LoanLineModel(Flight::db())
        );
        $loan = $service->get((int) $id);
        if ($loan === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’emprunt demandé est introuvable.']);
            return;
        }

        Flight::render('loans/show', [
            'loan' => $loan,
            'success' => Flash::pull('success'),
            'csrf' => CsrfService::token(),
        ]);
    }
    public function create(): void
    {
        Flight::render('loans/create', $this->formData([], [], Flash::pull('success')));
    }

    public function store(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }
        // L'agent est l'utilisateur connecté, il ne doit pas pouvoir être usurpé depuis le formulaire.
        $_POST['handled_by_user_id'] = (string) ($_SESSION['user']['id'] ?? '');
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

    public function delete(string $id): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $id = (int) $id;
        $db = Flight::db();
        $loan = (new LoanModel($db))->findById($id);
        if ($loan === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’emprunt demandé est introuvable.']);
            return;
        }

        $deleted = (new LoanService(
            $db,
            new LoanModel($db),
            new LoanLineModel($db),
            new CopyModel($db),
            new MemberModel($db),
            new UserModel($db)
        ))->delete($id);

        if (!$deleted) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’emprunt demandé est introuvable.']);
            return;
        }

        Flash::set('success', 'L’emprunt a été supprimé et ses exemplaires actifs sont à nouveau disponibles.');
        Flight::redirect('/adherents/' . (int) $loan['member_id']);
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
            'csrf' => CsrfService::token(),
        ];
    }
}

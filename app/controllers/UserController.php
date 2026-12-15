<?php

namespace app\controllers;

use app\models\UserModel;
use app\services\AuditService;
use app\services\Flash;
use app\services\CsrfService;
use app\services\UserService;
use Flight;

class UserController
{
    public function index(): void
    {
        Flight::render('users/index', [
            'users' => (new UserModel(Flight::db()))->allForManagement(),
            'csrf' => CsrfService::token(),
            'success' => Flash::pull('success'),
        ]);
    }

    public function edit(string $id): void
    {
        $user = (new UserModel(Flight::db()))->findById((int) $id);
        if ($user === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’utilisateur demandé est introuvable.']);
            return;
        }

        unset($user['password_hash']);
        Flight::render('users/edit', [
            'user' => $user,
            'data' => $user,
            'errors' => [],
            'success' => Flash::pull('success'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function update(string $id): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }
        $id = (int) $id;
        $users = new UserModel(Flight::db());
        $user = $users->findById($id);
        if ($user === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’utilisateur demandé est introuvable.']);
            return;
        }

        $result = (new UserService($users))->update($id, $_POST);
        if ($result['errors'] === []) {
            $newRole = $result['data']['role'] ?? $user['role'];
            if ($user['role'] !== $newRole) {
                AuditService::recordFromSession(
                    Flight::db(),
                    'role_changed',
                    'user',
                    $id,
                    sprintf('Compte #%d (%s) : %s → %s', $id, $user['email'], $user['role'], $newRole)
                );
            }
            Flash::set('success', 'Les modifications du compte ont été enregistrées.');
            Flight::redirect('/utilisateurs/' . $id . '/modifier');
            return;
        }

        unset($user['password_hash']);
        Flight::response()->status(422);
        Flight::render('users/edit', [
            'user' => $user,
            'data' => array_merge($user, $result['data']),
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
        if ((int) ($_SESSION['user']['id'] ?? 0) === $id) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        if (!(new UserService(new UserModel(Flight::db())))->delete($id)) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’utilisateur demandé est introuvable.']);
            return;
        }

        AuditService::recordFromSession(Flight::db(), 'soft_delete', 'user', $id, 'Désactivation du compte utilisateur #' . $id);
        Flash::set('success', 'Le compte utilisateur a été désactivé.');
        Flight::redirect('/utilisateurs');
    }
}

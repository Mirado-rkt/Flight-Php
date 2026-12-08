<?php

namespace app\controllers;

use app\models\UserModel;
use app\services\Flash;
use app\services\UserService;
use Flight;

class UserController
{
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
        ]);
    }

    public function update(string $id): void
    {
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
        ]);
    }

    public function delete(string $id): void
    {
        $id = (int) $id;
        if (!(new UserService(new UserModel(Flight::db())))->delete($id)) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’utilisateur demandé est introuvable.']);
            return;
        }

        Flash::set('success', 'Le compte utilisateur a été désactivé.');
        Flight::redirect('/utilisateurs/' . $id . '/modifier');
    }
}

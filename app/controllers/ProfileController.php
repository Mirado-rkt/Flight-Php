<?php

namespace app\controllers;

use app\models\UserModel;
use app\services\CsrfService;
use app\services\EmailVerificationService;
use app\services\Flash;
use app\services\ProfileService;
use Flight;

class ProfileController
{
    public function show(): void
    {
        $user = (new UserModel(Flight::db()))->findById((int) $_SESSION['user']['id']);
        if ($user === null) { Flight::redirect('/connexion'); return; }
        unset($user['password_hash']);
        Flight::render('profile/edit', [
            'data' => $user, 'errors' => [], 'csrf' => CsrfService::token(),
            'success' => Flash::pull('success'),
            'verificationLink' => $_SESSION['email_change_demo_link'] ?? null,
        ]);
        unset($_SESSION['email_change_demo_link']);
    }

    public function update(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        $userId = (int) $_SESSION['user']['id'];
        $verification = new EmailVerificationService(Flight::db());
        $result = (new ProfileService(new UserModel(Flight::db()), $verification))->update($userId, $_POST);
        if (!empty($result['missing'])) {
            unset($_SESSION['user']);
            Flight::redirect('/connexion');
            return;
        }
        if ($result['errors'] === []) {
            $_SESSION['user']['full_name'] = $result['data']['full_name'];
            $_SESSION['user']['email'] = $result['data']['email'];
            if (!empty($result['verification_link'])) {
                Flash::set('success', 'Profil mis à jour. La nouvelle adresse sera appliquée après confirmation.');
                if ((getenv('APP_ENV') ?: 'development') !== 'production') {
                    $_SESSION['email_change_demo_link'] = $result['verification_link'];
                }
            } else {
                Flash::set('success', 'Votre profil a été mis à jour.');
            }
            Flight::redirect('/mon-profil');
            return;
        }
        Flight::response()->status(422);
        Flight::render('profile/edit', [
            'data' => $result['data'], 'errors' => $result['errors'],
            'csrf' => CsrfService::token(), 'success' => null, 'verificationLink' => null,
        ]);
    }
}

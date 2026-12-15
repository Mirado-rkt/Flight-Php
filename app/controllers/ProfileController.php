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
        $_SESSION['user']['email'] = $user['email'];
        $_SESSION['user']['pending_email'] = $user['pending_email'] ?? null;
        $_SESSION['user']['email_verified_at'] = $user['email_verified_at'] ?? null;
        Flight::render('profile/edit', [
            'data' => $user, 'errors' => [], 'csrf' => CsrfService::token(),
            'success' => Flash::pull('success'), 'error' => Flash::pull('error'),
        ]);
    }

    public function update(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        $db = Flight::db();
        $userModel = new UserModel($db);
        $userId = (int) $_SESSION['user']['id'];
        $result = (new ProfileService($userModel))->update($userId, $_POST);
        if (!empty($result['missing'])) {
            unset($_SESSION['user']);
            Flight::redirect('/connexion');
            return;
        }
        if ($result['errors'] === []) {
            $_SESSION['user']['full_name'] = $result['data']['full_name'];
            $_SESSION['user']['email'] = $result['data']['email'];
            $_SESSION['user']['pending_email'] = $result['data']['pending_email'] ?? null;

            if (!empty($result['email_change_requested'])) {
                $link = (new EmailVerificationService($db, $userModel))
                    ->createToken($userId, (string) $result['email_change_requested']);
                if (($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'development') !== 'production') {
                    $_SESSION['email_verification_demo_link'] = $link;
                }
                Flash::set(
                    'success',
                    'Profil mis à jour. Votre ancienne adresse est conservée jusqu’à la confirmation de ' . $result['email_change_requested'] . '.'
                );
            } else {
                Flash::set('success', 'Votre profil a été mis à jour.');
            }
            Flight::redirect('/mon-profil');
            return;
        }
        Flight::response()->status(422);
        Flight::render('profile/edit', [
            'data' => $result['data'], 'errors' => $result['errors'],
            'csrf' => CsrfService::token(), 'success' => null, 'error' => null,
        ]);
    }
}

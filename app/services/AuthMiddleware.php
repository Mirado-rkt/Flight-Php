<?php

namespace app\services;

use Flight;

class AuthMiddleware
{
    public static function requireAuthenticated(): bool
    {
        if (!isset($_SESSION['user']['id'])) {
            $_SESSION['flash_error'] = 'Connectez-vous pour accéder à cette page.';
            Flight::redirect('/connexion');
            return false;
        }
        return true;
    }

    public static function requireRoles(array $roles): bool
    {
        if (!self::requireAuthenticated()) {
            return false;
        }
        if (!in_array($_SESSION['user']['role'] ?? '', $roles, true)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return false;
        }
        return true;
    }

    /** Exige que l'utilisateur connecté ait vérifié son adresse e-mail. */
    public static function requireVerifiedEmail(): bool
    {
        if (!self::requireAuthenticated()) {
            return false;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $user = (new \app\models\UserModel(Flight::db()))->findById($userId);
        if ($user === null) {
            unset($_SESSION['user']);
            Flight::redirect('/connexion');
            return false;
        }

        $_SESSION['user']['email_verified_at'] = $user['email_verified_at'] ?? null;
        $_SESSION['user']['email'] = $user['email'];
        $_SESSION['user']['pending_email'] = $user['pending_email'] ?? null;

        if (empty($user['email_verified_at'])) {
            Flash::set('error', 'Veuillez vérifier votre adresse e-mail avant d’effectuer cette action. Vous pouvez renvoyer le lien depuis votre profil.');
            Flight::redirect('/mon-profil');
            return false;
        }

        return true;
    }
}

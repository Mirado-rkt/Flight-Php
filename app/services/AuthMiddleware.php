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
}

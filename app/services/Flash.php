<?php

namespace app\services;

/** Gestion simple des messages flash en session. */
class Flash
{
    public static function set(string $key, string $message): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_flash'][$key] = $message;
        }
    }

    public static function pull(string $key): ?string
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['_flash'][$key])) {
            return null;
        }

        $message = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);

        return $message;
    }
}

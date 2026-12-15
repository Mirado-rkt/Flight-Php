<?php

namespace app\api;

use Flight;

class Reponse
{
    public static function ok($data, int $status = 200): void
    {
        Flight::json($data, $status);
    }

    public static function erreur(string $message, int $status): void
    {
        Flight::json(['erreur' => $message], $status);
    }
}

<?php

use app\controllers\AuthController;
use app\controllers\BookController;
use app\controllers\MemberController;
use app\services\AuthMiddleware;

$auth = new AuthController();
$books = new BookController();
$members = new MemberController();
$staffRoles = ['gestionnaire', 'administrateur'];

Flight::route('GET /inscription', [$auth, 'showRegister']);
Flight::route('POST /inscription', [$auth, 'register']);
Flight::route('GET /connexion', [$auth, 'showLogin']);
Flight::route('POST /connexion', [$auth, 'login']);
Flight::route('POST /connexion-rapide', [$auth, 'quickLogin']);
Flight::route('POST /deconnexion', [$auth, 'logout']);

// Catalogue accessible à tout compte authentifié.
Flight::route('GET /books', function () use ($books) {
    if (AuthMiddleware::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
        $books->index();
    }
});
Flight::route('GET /livres/@id:[0-9]+', function ($id) use ($books) {
    if (AuthMiddleware::requireRoles(['utilisateur', 'gestionnaire', 'administrateur'])) {
        $books->show($id);
    }
});

// La consultation des données personnelles des adhérents est réservée au personnel.
Flight::route('GET /members', function () use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) {
        $members->index();
    }
});
Flight::route('GET /adherents/@id:[0-9]+', function ($id) use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) {
        $members->show($id);
    }
});

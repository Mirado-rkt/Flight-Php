<?php

use app\controllers\AuthController;
use app\controllers\BorrowingController;
use app\controllers\BookController;
use app\controllers\CategoryController;
use app\controllers\LoanController;
use app\controllers\MemberController;
use app\controllers\UserController;
use app\services\AuthMiddleware;

$auth = new AuthController();
$borrowing = new BorrowingController();
$books = new BookController();
$categories = new CategoryController();
$loans = new LoanController();
$members = new MemberController();
$users = new UserController();

$allRoles = ['utilisateur', 'gestionnaire', 'administrateur'];
$staffRoles = ['gestionnaire', 'administrateur'];
$adminRole = ['administrateur'];

// Inscription et authentification publiques.
Flight::route('GET /inscription', [$auth, 'showRegister']);
Flight::route('POST /inscription', [$auth, 'register']);
Flight::route('GET /connexion', [$auth, 'showLogin']);
Flight::route('POST /connexion', [$auth, 'login']);
Flight::route('POST /connexion-rapide', [$auth, 'quickLogin']);
Flight::route('POST /deconnexion', [$auth, 'logout']);
Flight::route('GET /mon-espace', function () use ($borrowing) {
    if (AuthMiddleware::requireRoles(['utilisateur'])) { $borrowing->index(); }
});
Flight::route('POST /mon-espace/emprunts/@id:[0-9]+/retourner', function ($id) use ($borrowing) {
    if (AuthMiddleware::requireRoles(['utilisateur'])) { $borrowing->returnLoan($id); }
});

// Catalogue : lecture pour tout compte connecté, gestion réservée au personnel.
Flight::route('GET /books', function () use ($books, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $books->index(); }
});
Flight::route('GET /livres/nouveau', function () use ($books, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $books->create(); }
});
Flight::route('POST /livres', function () use ($books, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $books->store(); }
});
Flight::route('GET /livres/@id:[0-9]+/modifier', function ($id) use ($books, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $books->edit($id); }
});
Flight::route('POST /livres/@id:[0-9]+', function ($id) use ($books, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $books->update($id); }
});
Flight::route('POST /livres/@id:[0-9]+/exemplaires', function ($id) use ($books, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $books->updateInventory($id); }
});
Flight::route('POST /livres/@id:[0-9]+/emprunter', function ($id) use ($borrowing) {
    if (AuthMiddleware::requireRoles(['utilisateur'])) { $borrowing->borrow($id); }
});
Flight::route('POST /livres/@id:[0-9]+/supprimer', function ($id) use ($books, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $books->delete($id); }
});
Flight::route('GET /livres/@id:[0-9]+', function ($id) use ($books, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $books->show($id); }
});

// Données d'adhérents et opérations de prêt réservées au personnel.
Flight::route('GET /members', function () use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $members->index(); }
});
Flight::route('GET /adherents/nouveau', function () use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $members->create(); }
});
Flight::route('POST /adherents', function () use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $members->store(); }
});
Flight::route('GET /adherents/@id:[0-9]+/modifier', function ($id) use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $members->edit($id); }
});
Flight::route('POST /adherents/@id:[0-9]+', function ($id) use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $members->update($id); }
});
Flight::route('POST /adherents/@id:[0-9]+/supprimer', function ($id) use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $members->delete($id); }
});
Flight::route('GET /adherents/@id:[0-9]+', function ($id) use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $members->show($id); }
});
Flight::route('GET /emprunts/nouveau', function () use ($loans, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $loans->create(); }
});
Flight::route('POST /emprunts', function () use ($loans, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $loans->store(); }
});
Flight::route('GET /emprunts/@id:[0-9]+', function ($id) use ($loans, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $loans->show($id); }
});
Flight::route('POST /emprunts/@id:[0-9]+/supprimer', function ($id) use ($loans, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $loans->delete($id); }
});

// Gestion des comptes réservée à l'administrateur.
Flight::route('GET /utilisateurs', function () use ($users, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $users->index(); }
});
Flight::route('GET /utilisateurs/@id:[0-9]+/modifier', function ($id) use ($users, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $users->edit($id); }
});
Flight::route('POST /utilisateurs/@id:[0-9]+', function ($id) use ($users, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $users->update($id); }
});
Flight::route('POST /utilisateurs/@id:[0-9]+/supprimer', function ($id) use ($users, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $users->delete($id); }
});

// Catégories : création réservée au personnel.
Flight::route('GET /categories/nouvelle', function () use ($categories, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $categories->create(); }
});
Flight::route('POST /categories', function () use ($categories, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $categories->store(); }
});

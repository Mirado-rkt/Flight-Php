<?php

use app\controllers\AuditController;
use app\controllers\AuthController;
use app\controllers\BookController;
use app\controllers\CategoryController;
use app\controllers\DashboardController;
use app\controllers\MemberController;
use app\controllers\OrderController;
use app\controllers\PreferenceController;
use app\controllers\ProfileController;
use app\controllers\TrashController;
use app\controllers\UserController;
use app\services\AuthMiddleware;

$audit = new AuditController();
$auth = new AuthController();
$books = new BookController();
$categories = new CategoryController();
$dashboard = new DashboardController();
$members = new MemberController();
$orders = new OrderController();
$profile = new ProfileController();
$trash = new TrashController();
$users = new UserController();
$preferences = new PreferenceController();

$allRoles = ['utilisateur', 'gestionnaire', 'administrateur'];
$staffRoles = ['gestionnaire', 'administrateur'];
$adminRole = ['administrateur'];

// Inscription et authentification publiques.
Flight::route('GET /inscription', [$auth, 'showRegister']);
Flight::route('POST /inscription', [$auth, 'register']);
Flight::route('GET /verifier-email', [$auth, 'verifyEmail']);
Flight::route('POST /verifier-email/renvoyer', function () use ($auth) {
    if (AuthMiddleware::requireAuthenticated()) { $auth->resendVerification(); }
});
Flight::route('GET /connexion', [$auth, 'showLogin']);
Flight::route('POST /connexion', [$auth, 'login']);
Flight::route('GET /mot-de-passe-oublie', [$auth, 'showForgotPassword']);
Flight::route('POST /mot-de-passe-oublie', [$auth, 'requestPasswordReset']);
Flight::route('GET /reinitialiser-mot-de-passe', [$auth, 'showResetPassword']);
Flight::route('POST /reinitialiser-mot-de-passe', [$auth, 'resetPassword']);
Flight::route('POST /connexion-rapide', [$auth, 'quickLogin']);
Flight::route('POST /deconnexion', [$auth, 'logout']);
Flight::route('GET /mes-preferences', [$preferences, 'show']);
Flight::route('POST /mes-preferences', [$preferences, 'update']);

Flight::route('GET /mon-espace', function () use ($allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) {
        Flight::redirect('/commandes');
    }
});
Flight::route('GET /mon-profil', function () use ($profile, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $profile->show(); }
});
Flight::route('POST /mon-profil', function () use ($profile, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $profile->update(); }
});

// Catalogue : lecture pour tout compte connecté, écriture réservée au gestionnaire/admin.
Flight::route('GET /books', function () use ($books, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $books->index(); }
});
Flight::route('GET /livres', function () use ($books, $allRoles) {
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
Flight::route('POST /livres/@id:[0-9]+/supprimer', function ($id) use ($books, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $books->delete($id); }
});
Flight::route('GET /livres/@id:[0-9]+', function ($id) use ($books, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $books->show($id); }
});

// Catégories : lecture pour tout compte connecté, création réservée au gestionnaire/admin.
Flight::route('GET /categories', function () use ($categories, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $categories->index(); }
});
Flight::route('GET /categories/nouvelle', function () use ($categories, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $categories->create(); }
});
Flight::route('POST /categories', function () use ($categories, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $categories->store(); }
});
Flight::route('POST /categories/@id:[0-9]+/supprimer', function ($id) use ($categories, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $categories->delete($id); }
});

// Clients : gestion réservée au gestionnaire/admin.
Flight::route('GET /members', function () use ($members, $staffRoles) {
    if (AuthMiddleware::requireRoles($staffRoles)) { $members->index(); }
});
Flight::route('GET /adherents', function () use ($members, $staffRoles) {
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

// Commandes : création et modification de brouillon réservées à l'utilisateur ; traitement et consultation pour le personnel.
Flight::route('GET /commandes', function () use ($orders, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $orders->index(); }
});
Flight::route('GET /commandes/nouvelle', function () use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->create(); }
});
Flight::route('POST /commandes', function () use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->store(); }
});
Flight::route('GET /panier', function () use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->showCart(); }
});
Flight::route('POST /panier/mettre-a-jour', function () use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->updateCart(); }
});
Flight::route('POST /panier/@bookId:[0-9]+/retirer', function ($bookId) use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->removeCartItem($bookId); }
});
Flight::route('POST /panier/commander', function () use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->checkoutCart(); }
});
Flight::route('POST /livres/@id:[0-9]+/ajouter-commande', function ($id) use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->addBook($id); }
});
Flight::route('GET /commandes/@id:[0-9]+', function ($id) use ($orders, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $orders->show($id); }
});
Flight::route('POST /commandes/@id:[0-9]+/lignes/@lineId:[0-9]+/quantite', function ($id, $lineId) use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->adjustLineQuantity($id, $lineId); }
});
Flight::route('POST /commandes/@id:[0-9]+/lignes/@lineId:[0-9]+/supprimer', function ($id, $lineId) use ($orders) {
    if (AuthMiddleware::requireRoles(['utilisateur']) && AuthMiddleware::requireVerifiedEmail()) { $orders->removeLine($id, $lineId); }
});
Flight::route('POST /commandes/@id:[0-9]+/statut', function ($id) use ($orders, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $orders->changeStatus($id); }
});
Flight::route('POST /commandes/@id:[0-9]+/archiver', function ($id) use ($orders, $allRoles) {
    if (AuthMiddleware::requireRoles($allRoles)) { $orders->archive($id); }
});

// Tableau de bord et gestion des comptes réservés à l'administrateur.
Flight::route('GET /tableau-de-bord', function () use ($dashboard, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $dashboard->index(); }
});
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
Flight::route('GET /corbeille', function () use ($trash, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $trash->index(); }
});
Flight::route('POST /corbeille/@type/@id:[0-9]+/restaurer', function ($type, $id) use ($trash, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $trash->restore($type, $id); }
});
Flight::route('POST /corbeille/@type/@id:[0-9]+/purger', function ($type, $id) use ($trash, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $trash->purge($type, $id); }
});
Flight::route('GET /admin/journal', function () use ($audit, $adminRole) {
    if (AuthMiddleware::requireRoles($adminRole)) { $audit->index(); }
});

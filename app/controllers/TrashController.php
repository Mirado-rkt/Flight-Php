<?php

namespace app\controllers;

use app\models\BookModel;
use app\models\CategoryModel;
use app\models\MemberModel;
use app\models\OrderModel;
use app\services\AuditService;
use app\services\BookService;
use app\services\CategoryService;
use app\services\CsrfService;
use app\services\Flash;
use app\services\MemberService;
use app\services\OrderService;
use Flight;
use PDOException;

class TrashController
{
    public function index(): void
    {
        $db = Flight::db();
        Flight::render('trash/index', [
            'books' => (new BookModel($db))->archived(),
            'categories' => (new CategoryModel($db))->archived(),
            'members' => (new MemberModel($db))->archived(),
            'orders' => (new OrderModel($db))->archived(),
            'csrf' => CsrfService::token(),
            'success' => Flash::pull('success'),
            'error' => Flash::pull('error'),
        ]);
    }

    public function purge(string $type, string $id): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        $id = (int) $id;
        $db = Flight::db();
        try {
            switch ($type) {
                case 'books': $deleted = (new BookService(new BookModel($db)))->purge($id); break;
                case 'categories': $deleted = (new CategoryService(new CategoryModel($db)))->purge($id); break;
                case 'members': $deleted = (new MemberService(new MemberModel($db)))->purge($id); break;
                case 'orders':
                    $deleted = (new OrderService($db, new OrderModel($db), new \app\models\OrderLineModel($db), new BookModel($db), new MemberModel($db)))->purge($id);
                    break;
                default: $deleted = false;
            }
            if ($deleted) {
                AuditService::recordFromSession($db, 'hard_delete', $type, $id, "Suppression définitive ({$type} #{$id})");
            }
            Flash::set($deleted ? 'success' : 'error', $deleted
                ? 'L’élément archivé a été supprimé définitivement.'
                : 'Élément introuvable ou non archivé; seule une archive peut être purgée.');
        } catch (PDOException $exception) {
            Flash::set('error', 'Suppression impossible : cet élément est encore référencé par des données liées. Archivez ou traitez ces données avant la purge.');
        }
        Flight::redirect('/corbeille');
    }

    public function restore(string $type, string $id): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        $id = (int) $id;
        $db = Flight::db();
        switch ($type) {
            case 'books': $restored = (new BookService(new BookModel($db)))->restore($id); break;
            case 'categories': $restored = (new CategoryService(new CategoryModel($db)))->restore($id); break;
            case 'members': $restored = (new MemberService(new MemberModel($db)))->restore($id); break;
            case 'orders':
                $restored = (new OrderService($db, new OrderModel($db), new \app\models\OrderLineModel($db), new BookModel($db), new MemberModel($db)))->restore($id);
                break;
            default: $restored = false;
        }
        if ($restored) {
            AuditService::recordFromSession($db, 'restore', $type, $id, "Restauration ({$type} #{$id})");
        }
        Flash::set($restored ? 'success' : 'error', $restored
            ? 'L’élément a été restauré.'
            : 'Élément introuvable ou déjà actif.');
        Flight::redirect('/corbeille');
    }
}

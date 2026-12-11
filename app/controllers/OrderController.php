<?php

namespace app\controllers;

use app\models\BookModel;
use app\models\MemberModel;
use app\models\OrderLineModel;
use app\models\OrderModel;
use app\services\CsrfService;
use app\services\Flash;
use app\services\OrderService;
use Flight;

class OrderController
{
    private function service(): OrderService
    {
        $db = Flight::db();

        return new OrderService(
            $db,
            new OrderModel($db),
            new OrderLineModel($db),
            new BookModel($db),
            new MemberModel($db)
        );
    }

    public function index(): void
    {
        $user = $_SESSION['user'];
        $data = $this->service()->listForCurrentUser($user, Flight::request()->query->getData());
        $data['user'] = $user;
        $data['success'] = Flash::pull('success');
        $data['error'] = Flash::pull('error');
        $data['csrf'] = CsrfService::token();

        Flight::render('orders/index', $data);
    }

    public function create(): void
    {
        $db = Flight::db();
        $user = $_SESSION['user'];
        $isStaff = in_array($user['role'] ?? '', ['gestionnaire', 'administrateur'], true);

        Flight::render('orders/create', [
            'user' => $user,
            'isStaff' => $isStaff,
            'members' => $isStaff ? (new MemberModel($db))->allActive() : [],
            'books' => (new BookModel($db))->allAvailableForOrder(),
            'data' => ['ordered_at' => date('Y-m-d'), 'quantities' => []],
            'errors' => [],
            'success' => Flash::pull('success'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function store(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $db = Flight::db();
        $user = $_SESSION['user'];
        $isStaff = in_array($user['role'] ?? '', ['gestionnaire', 'administrateur'], true);
        $result = $this->service()->create($user, $_POST);

        if ($result['errors'] === []) {
            Flash::set('success', 'La commande #' . $result['id'] . ' a été enregistrée.');
            Flight::redirect('/commandes/' . $result['id']);
            return;
        }

        Flight::response()->status(422);
        Flight::render('orders/create', [
            'user' => $user,
            'isStaff' => $isStaff,
            'members' => $isStaff ? (new MemberModel($db))->allActive() : [],
            'books' => (new BookModel($db))->allAvailableForOrder(),
            'data' => $result['data'],
            'errors' => $result['errors'],
            'success' => null,
            'csrf' => CsrfService::token(),
        ]);
    }

    public function show(string $id): void
    {
        $orderId = (int) $id;
        $user = $_SESSION['user'];
        $result = $this->service()->getDetailForUser($orderId, $user);

        if ($result['status'] === 404) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'La commande demandée est introuvable.']);
            return;
        }
        if ($result['status'] === 403) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        Flight::render('orders/show', [
            'order' => $result['order'],
            'books' => (new BookModel(Flight::db()))->allAvailableForOrder(),
            'user' => $user,
            'isStaff' => in_array($user['role'] ?? '', ['gestionnaire', 'administrateur'], true),
            'success' => Flash::pull('success'),
            'error' => Flash::pull('error'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function adjustLineQuantity(string $id, string $lineId): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $orderId = (int) $id;
        $delta = (int) ($_POST['delta'] ?? 0);
        $result = $this->service()->adjustLineQuantity($orderId, (int) $lineId, $_SESSION['user'], $delta);

        if ($result['status'] === 403) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }
        if ($result['status'] === 404) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => $result['error']]);
            return;
        }

        Flash::set($result['error'] === null ? 'success' : 'error', $result['error'] ?? 'Quantité mise à jour et total recalculé.');
        Flight::redirect('/commandes/' . $orderId);
    }

    public function removeLine(string $id, string $lineId): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $orderId = (int) $id;
        $result = $this->service()->removeLine($orderId, (int) $lineId, $_SESSION['user']);

        if ($result['status'] === 403) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }
        if ($result['status'] === 404) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => $result['error']]);
            return;
        }

        Flash::set($result['error'] === null ? 'success' : 'error', $result['error'] ?? 'Ligne supprimée et total recalculé.');
        Flight::redirect('/commandes/' . $orderId);
    }

    public function changeStatus(string $id): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $orderId = (int) $id;
        $newStatus = (string) ($_POST['status'] ?? '');
        $result = $this->service()->changeStatus($orderId, $_SESSION['user'], $newStatus);

        if ($result['status'] === 403) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }
        if ($result['status'] === 404) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => $result['error']]);
            return;
        }

        Flash::set($result['error'] === null ? 'success' : 'error', $result['error'] ?? 'Statut de la commande mis à jour.');
        Flight::redirect('/commandes/' . $orderId);
    }

    public function archive(string $id): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        try {
            if (!$this->service()->archive((int) $id, $_SESSION['user'])) {
                Flight::response()->status(404);
                Flight::render('errors/404', ['message' => 'La commande est introuvable ou déjà archivée.']);
                return;
            }
            Flash::set('success', 'La commande a été archivée; ses lignes sont conservées.');
        } catch (\RuntimeException $exception) {
            Flash::set('error', $exception->getMessage());
        }
        Flight::redirect('/commandes');
    }

    public function addBook(string $bookId): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $id = (int) $bookId;
        $quantity = max(1, (int) ($_POST['quantity'] ?? 1));
        $result = $this->service()->addBookToUserDraftOrder($_SESSION['user'], $id, $quantity);

        if ($result['status'] === 403) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }
        if ($result['status'] === 404) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => $result['error']]);
            return;
        }

        Flash::set(
            $result['error'] === null ? 'success' : 'error',
            $result['error'] ?? ('Livre ajouté à la commande #' . $result['order_id'] . '.')
        );
        Flight::redirect('/commandes/' . $result['order_id']);
    }
}

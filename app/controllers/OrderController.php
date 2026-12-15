<?php

namespace app\controllers;

use app\models\BookModel;
use app\models\MemberModel;
use app\models\OrderLineModel;
use app\models\OrderModel;
use app\services\CsrfService;
use app\services\CartService;
use app\services\Flash;
use app\services\OrderService;
use Flight;

class OrderController
{
    private function cart(): CartService
    {
        return new CartService(new BookModel(Flight::db()));
    }

    public function showCart(): void
    {
        $items = $this->cart()->items((int) $_SESSION['user']['id']);
        $total = array_sum(array_column($items, 'line_total'));
        Flight::render('orders/cart', [
            'items' => $items,
            'total' => $total,
            'success' => Flash::pull('success'),
            'error' => Flash::pull('error'),
            'csrf' => CsrfService::token(),
        ]);
    }

    public function updateCart(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        $error = $this->cart()->update((int) $_SESSION['user']['id'], is_array($_POST['quantities'] ?? null) ? $_POST['quantities'] : []);
        Flash::set($error === null ? 'success' : 'error', $error ?? 'Le panier a été mis à jour.');
        Flight::redirect('/panier');
    }

    public function removeCartItem(string $bookId): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        $this->cart()->remove((int) $_SESSION['user']['id'], (int) $bookId);
        Flash::set('success', 'Le livre a été retiré du panier.');
        Flight::redirect('/panier');
    }

    public function checkoutCart(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        $cart = $this->cart();
        $items = $cart->items((int) $_SESSION['user']['id']);
        $quantities = [];
        foreach ($items as $item) {
            if ($item['book'] === null) {
                Flash::set('error', 'Un livre du panier n’est plus disponible. Retirez-le avant de valider la commande.');
                Flight::redirect('/panier');
                return;
            }
            $quantities[(int) $item['book']['id']] = $item['quantity'];
        }
        $result = $this->service()->create($_SESSION['user'], [
            'ordered_at' => date('Y-m-d'),
            'quantities' => $quantities,
            'notes' => is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '',
        ]);
        if ($result['errors'] !== []) {
            Flash::set('error', reset($result['errors']));
            Flight::redirect('/panier');
            return;
        }
        $cart->clear((int) $_SESSION['user']['id']);
        Flash::set('success', 'La commande #' . $result['id'] . ' a été envoyée.');
        Flight::redirect('/commandes/' . $result['id']);
    }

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
        $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        $error = $quantity === false
            ? 'Saisissez une quantité entière valide.'
            : $this->cart()->add((int) $_SESSION['user']['id'], $id, (int) $quantity);
        Flash::set($error === null ? 'success' : 'error', $error ?? 'Livre ajouté au panier.');
        Flight::redirect('/panier');
    }
}

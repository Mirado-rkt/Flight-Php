<?php

namespace app\services;

use app\models\BookModel;

class CartService
{
    private BookModel $books;

    public function __construct(BookModel $books)
    {
        $this->books = $books;
    }

    public function items(int $userId): array
    {
        $this->initialize($userId);
        $items = [];
        foreach ($_SESSION['cart'] as $bookId => $quantity) {
            $book = $this->books->findById((int) $bookId);
            $items[] = [
                'book' => $book,
                'quantity' => (int) $quantity,
                'line_total' => $book === null ? 0 : round((float) $book['price'] * (int) $quantity, 2),
            ];
        }
        return $items;
    }

    public function add(int $userId, int $bookId, int $quantity): ?string
    {
        $this->initialize($userId);
        $book = $this->books->findById($bookId);
        if ($book === null) {
            return 'Livre introuvable.';
        }
        if ($quantity < 1 || $quantity > (int) $book['stock']) {
            return 'La quantité demandée dépasse le stock disponible.';
        }
        $newQuantity = (int) ($_SESSION['cart'][$bookId] ?? 0) + $quantity;
        if ($newQuantity > (int) $book['stock']) {
            return 'La quantité totale dans le panier dépasse le stock disponible.';
        }
        $_SESSION['cart'][$bookId] = $newQuantity;
        return null;
    }

    public function update(int $userId, array $quantities): ?string
    {
        $this->initialize($userId);
        $updated = [];
        foreach ($_SESSION['cart'] as $bookId => $currentQuantity) {
            $rawQuantity = $quantities[$bookId] ?? $currentQuantity;
            if (!is_scalar($rawQuantity) || filter_var($rawQuantity, FILTER_VALIDATE_INT) === false) {
                return 'Chaque quantité doit être un nombre entier.';
            }
            $quantity = (int) $rawQuantity;
            if ($quantity === 0) {
                continue;
            }
            $book = $this->books->findById((int) $bookId);
            if ($book === null) {
                continue;
            }
            if ($quantity < 1 || $quantity > (int) $book['stock']) {
                return 'Une quantité demandée dépasse le stock disponible.';
            }
            $updated[(int) $bookId] = $quantity;
        }
        $_SESSION['cart'] = $updated;
        return null;
    }

    public function remove(int $userId, int $bookId): void
    {
        $this->initialize($userId);
        unset($_SESSION['cart'][$bookId]);
    }

    public function clear(int $userId): void
    {
        $this->initialize($userId);
        $_SESSION['cart'] = [];
    }

    private function initialize(int $userId): void
    {
        if ((int) ($_SESSION['cart_user_id'] ?? 0) !== $userId) {
            $_SESSION['cart_user_id'] = $userId;
            $_SESSION['cart'] = [];
        }
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }
}

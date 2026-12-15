<?php

namespace app\services;

use app\models\BookModel;
use app\models\MemberModel;
use app\models\OrderLineModel;
use app\models\OrderModel;
use app\models\OrderStatusHistoryModel;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

class OrderService
{
    public const STATUSES = ['envoyee', 'traitee', 'annulee'];

    private PDO $db;
    private OrderModel $orders;
    private OrderLineModel $lines;
    private BookModel $books;
    private MemberModel $members;
    private OrderStatusHistoryModel $statusHistory;

    public function __construct(
        PDO $db,
        OrderModel $orders,
        OrderLineModel $lines,
        BookModel $books,
        MemberModel $members
    ) {
        $this->db = $db;
        $this->orders = $orders;
        $this->lines = $lines;
        $this->books = $books;
        $this->members = $members;
        $this->statusHistory = new OrderStatusHistoryModel($db);
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS order_status_history (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                old_status TEXT NOT NULL CHECK (old_status IN ('envoyee', 'traitee', 'annulee')),
                new_status TEXT NOT NULL CHECK (new_status IN ('envoyee', 'traitee', 'annulee')),
                user_id INTEGER,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            )"
        );
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_order_status_history_order_time ON order_status_history(order_id, created_at, id)');
    }

    /** Liste les commandes visibles par l'utilisateur avec recherche, filtres, tri et pagination. */
    public function listForCurrentUser(array $currentUser, array $query = [], int $pageSize = 10): array
    {
        $isStaff = in_array($currentUser['role'] ?? '', ['gestionnaire', 'administrateur'], true);
        $userId = $isStaff ? null : (int) $currentUser['id'];

        $q = trim((string) ($query['q'] ?? ''));
        $status = (string) ($query['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $status = '';
        }
        $dateFrom = $this->isValidDate((string) ($query['date_from'] ?? '')) ? (string) $query['date_from'] : '';
        $dateTo = $this->isValidDate((string) ($query['date_to'] ?? '')) ? (string) $query['date_to'] : '';

        $allowedSorts = ['id', 'ordered_at', 'client', 'total_amount', 'status'];
        $sort = in_array($query['sort'] ?? '', $allowedSorts, true) ? (string) $query['sort'] : 'ordered_at';
        $dir = strtolower((string) ($query['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $filters = [
            'q' => $q,
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $pageSize = max(1, min($pageSize, 50));
        $total = $this->orders->countWithDetails($userId, $filters);
        $totalPages = max(1, (int) ceil($total / $pageSize));
        $parsedPage = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = max(1, min($parsedPage !== false && $parsedPage > 0 ? (int) $parsedPage : 1, $totalPages));

        return [
            'orders' => $this->orders->listWithDetails($userId, $filters, $sort, $dir, $pageSize, ($page - 1) * $pageSize),
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'pageSize' => $pageSize,
            'total' => $total,
            'totalPages' => $totalPages,
        ];
    }

    /** Retourne le détail d'une commande si l'utilisateur a le droit de la consulter. */
    public function getDetailForUser(int $orderId, array $currentUser): array
    {
        $order = $this->orders->findDetail($orderId);
        if ($order === null) {
            return ['status' => 404, 'order' => null];
        }

        $isStaff = in_array($currentUser['role'] ?? '', ['gestionnaire', 'administrateur'], true);
        if (!$isStaff && (int) $order['user_id'] !== (int) $currentUser['id']) {
            return ['status' => 403, 'order' => null];
        }

        $order['lines'] = $this->lines->forOrder($orderId);
        $order['status_history'] = $this->statusHistory->forOrder($orderId);

        return ['status' => 200, 'order' => $order];
    }

    /** Met à jour les champs non calculés d'une commande envoyée appartenant à l'utilisateur indiqué. */
    public function updateApiDetails(int $orderId, array $currentUser, array $input): array
    {
        $order = $this->orders->findById($orderId);
        if ($order === null) { return ['status' => 404, 'error' => 'Commande introuvable.']; }
        if (($currentUser['role'] ?? '') !== 'utilisateur' || (int) $order['user_id'] !== (int) ($currentUser['id'] ?? 0)) {
            return ['status' => 403, 'error' => 'Vous ne pouvez modifier que vos propres commandes.'];
        }
        if ($order['status'] !== 'envoyee') {
            return ['status' => 422, 'error' => 'Seule une commande envoyée peut être modifiée.'];
        }
        $allowedFields = ['date_cmd', 'notes'];
        if (array_diff(array_keys($input), $allowedFields) !== []) {
            return ['status' => 400, 'error' => 'Seuls date_cmd et notes peuvent être modifiés.'];
        }
        $updates = [];
        if (array_key_exists('date_cmd', $input)) {
            if (!is_string($input['date_cmd']) || !$this->isValidDate($input['date_cmd'])) {
                return ['status' => 400, 'error' => 'date_cmd doit être une date valide au format AAAA-MM-JJ.'];
            }
            $updates['ordered_at'] = $input['date_cmd'];
        }
        if (array_key_exists('notes', $input)) {
            if (!is_string($input['notes']) || mb_strlen($input['notes']) > 1000) {
                return ['status' => 400, 'error' => 'notes doit être un texte de 1000 caractères maximum.'];
            }
            $updates['notes'] = trim($input['notes']) === '' ? null : trim($input['notes']);
        }
        if ($updates === []) { return ['status' => 400, 'error' => 'Aucun champ modifiable fourni.']; }
        $this->orders->update($orderId, $updates);
        return ['status' => 200, 'error' => null];
    }

    /** Archive une commande sans supprimer ses lignes ni son historique. */
    public function archive(int $orderId, array $currentUser): bool
    {
        $order = $this->orders->findById($orderId);
        if ($order === null) { return false; }
        $isStaff = in_array($currentUser['role'] ?? '', ['gestionnaire', 'administrateur'], true);
        if (!$isStaff && ((int) $order['user_id'] !== (int) ($currentUser['id'] ?? 0) || $order['status'] !== 'envoyee')) {
            throw new RuntimeException('Vous pouvez archiver uniquement vos commandes envoyées.');
        }
        return $this->orders->softDelete($orderId);
    }

    /** Purge uniquement une commande déjà archivée; ses lignes sont supprimées en cascade. */
    public function purge(int $orderId): bool
    {
        $order = $this->orders->findIncludingDeletedById($orderId);
        return $order !== null && $order['deleted_at'] !== null && $this->orders->delete($orderId);
    }

    public function restore(int $orderId): bool
    {
        return $this->orders->restore($orderId);
    }

    /**
     * Crée une commande (statut initial : envoyee) avec une ou plusieurs lignes.
     *
     * @return array{id: ?int, errors: array<string, string>, data: array<string, mixed>}
     */
    public function create(array $currentUser, array $input): array
    {
        if (($currentUser['role'] ?? '') !== 'utilisateur') {
            return ['id' => null, 'errors' => ['lines' => 'Seul un utilisateur peut passer une commande.'], 'data' => []];
        }

        $errors = [];
        $member = $this->members->ensureForUser($currentUser);
        $memberId = (int) $member['id'];

        $orderedAt = trim((string) ($input['ordered_at'] ?? date('Y-m-d')));
        if (!$this->isValidDate($orderedAt)) {
            $errors['ordered_at'] = 'La date de commande est invalide (format AAAA-MM-JJ attendu).';
        }

        $notes = trim((string) ($input['notes'] ?? ''));
        if ($notes !== '' && mb_strlen($notes) > 1000) {
            $errors['notes'] = 'Les notes ne doivent pas dépasser 1000 caractères.';
        }

        $rawQuantities = $input['quantities'] ?? [];
        $parsedLines = [];
        if (is_array($rawQuantities)) {
            foreach ($rawQuantities as $bookIdRaw => $qtyRaw) {
                if ($qtyRaw === '' || $qtyRaw === null || (string) $qtyRaw === '0') {
                    continue;
                }
                $bookId = filter_var($bookIdRaw, FILTER_VALIDATE_INT);
                $qty = filter_var($qtyRaw, FILTER_VALIDATE_INT);
                if ($bookId === false || $bookId <= 0) {
                    $errors['lines'] = 'Identifiant de livre invalide dans la commande.';
                    break;
                }
                if ($qty === false || $qty <= 0) {
                    $errors['lines'] = 'Chaque quantité commandée doit être un entier strictement positif.';
                    break;
                }
                $parsedLines[(int) $bookId] = (int) $qty;
            }
        }

        if (!isset($errors['lines']) && $parsedLines === []) {
            $errors['lines'] = 'Veuillez saisir une quantité d’au moins un livre.';
        }

        $resolvedLines = [];
        $totalAmount = 0.0;
        if (!isset($errors['lines'])) {
            foreach ($parsedLines as $bookId => $qty) {
                $book = $this->books->findById($bookId);
                if ($book === null) {
                    $errors['lines'] = 'Un des livres sélectionnés est introuvable.';
                    break;
                }
                if ((int) $book['stock'] < $qty) {
                    $errors['lines'] = sprintf(
                        'Stock insuffisant pour « %s » (demandé : %d).',
                        $book['title'],
                        $qty
                    );
                    break;
                }
                $unitPrice = round((float) $book['price'], 2);
                $lineTotal = round($unitPrice * $qty, 2);
                $totalAmount = round($totalAmount + $lineTotal, 2);
                $resolvedLines[] = [
                    'book_id' => $bookId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }
        }

        $data = [
            'member_id' => $memberId,
            'ordered_at' => $orderedAt,
            'notes' => $notes === '' ? null : $notes,
            'quantities' => is_array($rawQuantities) ? $rawQuantities : [],
        ];

        if ($errors !== []) {
            return ['id' => null, 'errors' => $errors, 'data' => $data];
        }

        $this->db->beginTransaction();
        try {
            $orderId = $this->orders->create([
                'user_id' => (int) $currentUser['id'],
                'member_id' => $data['member_id'],
                'status' => 'envoyee',
                'total_amount' => $totalAmount,
                'notes' => $data['notes'],
                'ordered_at' => $orderedAt,
            ]);

            foreach ($resolvedLines as $line) {
                $this->lines->create([
                    'order_id' => $orderId,
                    'book_id' => $line['book_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return ['id' => $orderId, 'errors' => [], 'data' => $data];
    }

    /**
     * Ajoute un livre à la commande envoyée la plus récente de l'utilisateur (ou crée une commande envoyée).
     *
     * @return array{status: int, order_id: ?int, error: ?string}
     */
    public function addBookToUserDraftOrder(array $currentUser, int $bookId, int $quantity = 1): array
    {
        if (($currentUser['role'] ?? '') !== 'utilisateur') {
            return ['status' => 403, 'order_id' => null, 'error' => 'Seul un utilisateur peut passer commande.'];
        }
        if ($quantity <= 0) {
            return ['status' => 422, 'order_id' => null, 'error' => 'La quantité doit être supérieure à zéro.'];
        }

        $book = $this->books->findById($bookId);
        if ($book === null) {
            return ['status' => 404, 'order_id' => null, 'error' => 'Le livre demandé est introuvable.'];
        }

        $openOrder = $this->orders->findLatestDraftForUser((int) $currentUser['id']);
        $this->db->beginTransaction();
        try {
            if ($openOrder === null) {
                $member = $this->members->ensureForUser($currentUser);
                $orderId = $this->orders->create([
                    'user_id' => (int) $currentUser['id'],
                    'member_id' => (int) $member['id'],
                    'status' => 'envoyee',
                    'total_amount' => 0,
                    'notes' => null,
                    'ordered_at' => date('Y-m-d'),
                ]);
            } else {
                $orderId = (int) $openOrder['id'];
            }

            $existing = $this->lines->findByOrderAndBook($orderId, $bookId);
            $newQty = $existing !== null ? ((int) $existing['quantity'] + $quantity) : $quantity;
            if ((int) $book['stock'] < $newQty) {
                $this->db->rollBack();
                return ['status' => 422, 'order_id' => $orderId, 'error' => 'Ce livre n’est plus disponible en quantité suffisante.'];
            }

            $unitPrice = round((float) $book['price'], 2);
            $lineTotal = round($unitPrice * $newQty, 2);
            if ($existing !== null) {
                $this->lines->update((int) $existing['id'], [
                    'quantity' => $newQty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
            } else {
                $this->lines->create([
                    'order_id' => $orderId,
                    'book_id' => $bookId,
                    'quantity' => $newQty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
            }

            $this->orders->recalculateTotal($orderId);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return ['status' => 200, 'order_id' => $orderId, 'error' => null];
    }

    /** Module la quantité d'une ligne (+1 ou -1) tant que la commande est au statut 'envoyee'. */
    public function adjustLineQuantity(int $orderId, int $lineId, array $currentUser, int $delta): array
    {
        if (!in_array($delta, [-1, 1], true)) {
            return ['status' => 422, 'error' => 'Variation de quantité invalide.'];
        }

        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['status' => 404, 'error' => 'Commande introuvable.'];
        }
        if (!$this->canModifyOrder($order, $currentUser)) {
            return ['status' => 403, 'error' => 'Vous ne pouvez modifier que vos propres commandes.'];
        }
        if ($order['status'] !== 'envoyee') {
            return ['status' => 422, 'error' => 'Seule une commande envoyée en attente peut être modifiée.'];
        }

        $line = $this->lines->findById($lineId);
        if ($line === null || (int) $line['order_id'] !== $orderId) {
            return ['status' => 404, 'error' => 'Ligne de commande introuvable.'];
        }

        $newQty = (int) $line['quantity'] + $delta;
        $book = $this->books->findById((int) $line['book_id']);
        if ($newQty > 0 && ($book === null || (int) $book['stock'] < $newQty)) {
            return ['status' => 422, 'error' => 'Stock insuffisant pour augmenter la quantité.'];
        }

        $this->db->beginTransaction();
        try {
            if ($newQty <= 0) {
                $this->lines->delete($lineId);
            } else {
                $unitPrice = round((float) $line['unit_price'], 2);
                $this->lines->update($lineId, [
                    'quantity' => $newQty,
                    'line_total' => round($unitPrice * $newQty, 2),
                ]);
            }
            $this->orders->recalculateTotal($orderId);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return ['status' => 200, 'error' => null];
    }

    /** Supprime une ligne d'une commande envoyée et recalcule le total. */
    public function removeLine(int $orderId, int $lineId, array $currentUser): array
    {
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['status' => 404, 'error' => 'Commande introuvable.'];
        }
        if (!$this->canModifyOrder($order, $currentUser)) {
            return ['status' => 403, 'error' => 'Vous ne pouvez modifier que vos propres commandes.'];
        }
        if ($order['status'] !== 'envoyee') {
            return ['status' => 422, 'error' => 'Seule une commande envoyée en attente peut être modifiée.'];
        }

        $line = $this->lines->findById($lineId);
        if ($line === null || (int) $line['order_id'] !== $orderId) {
            return ['status' => 404, 'error' => 'Ligne de commande introuvable.'];
        }

        $this->db->beginTransaction();
        try {
            $this->lines->delete($lineId);
            $this->orders->recalculateTotal($orderId);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return ['status' => 200, 'error' => null];
    }

    /** Change le statut d'une commande : seul le gestionnaire/admin valide ('traitee') ou annule ('annulee'). */
    public function changeStatus(int $orderId, array $currentUser, string $newStatus): array
    {
        if (!in_array($newStatus, self::STATUSES, true)) {
            return ['status' => 422, 'error' => 'Statut demandé invalide.'];
        }
        $isStaff = in_array($currentUser['role'] ?? '', ['gestionnaire', 'administrateur'], true);
        if (!$isStaff) {
            return ['status' => 403, 'error' => 'Seul un gestionnaire peut valider ou annuler une commande.'];
        }
        $this->db->beginTransaction();
        try {
            $order = $this->orders->findById($orderId);
            if ($order === null) {
                $this->db->rollBack();
                return ['status' => 404, 'error' => 'Commande introuvable.'];
            }
            $currentStatus = $order['status'];
            $allowedTransitions = [
                'envoyee' => ['traitee', 'annulee'],
                'traitee' => ['annulee'],
                'annulee' => [],
            ];
            if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
                $this->db->rollBack();
                return ['status' => 422, 'error' => 'Transition de statut non autorisée.'];
            }

            $lines = $this->lines->forOrder($orderId);
            if ($newStatus === 'traitee' && $lines === []) {
                $this->db->rollBack();
                return ['status' => 422, 'error' => 'Impossible de valider une commande sans aucune ligne.'];
            }
            if ($newStatus === 'traitee') {
                foreach ($lines as $line) {
                    if (!$this->books->decrementStock((int) $line['book_id'], (int) $line['quantity'])) {
                        throw new RuntimeException('Stock insuffisant pour « ' . $line['title'] . ' ».');
                    }
                }
            } elseif ($newStatus === 'annulee' && $currentStatus === 'traitee') {
                foreach ($lines as $line) {
                    $this->books->incrementStock((int) $line['book_id'], (int) $line['quantity']);
                }
            }

            $this->orders->update($orderId, ['status' => $newStatus]);
            $this->statusHistory->record(
                $orderId,
                $currentStatus,
                $newStatus,
                (int) $currentUser['id']
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception instanceof RuntimeException) {
                return ['status' => 422, 'error' => $exception->getMessage()];
            }
            throw $exception;
        }

        return ['status' => 200, 'error' => null];
    }

    private function canModifyOrder(array $order, array $currentUser): bool
    {
        return ($currentUser['role'] ?? '') === 'utilisateur'
            && (int) $order['user_id'] === (int) ($currentUser['id'] ?? 0);
    }

    private function isValidDate(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') !== false && $date->format('Y-m-d') === $value;
    }
}

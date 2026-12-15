<?php

namespace app\services;

use app\models\AuditLogModel;
use DateTimeImmutable;
use PDO;

class AuditService
{
    public const ACTIONS = [
        'login_failed' => 'Connexion échouée',
        'role_changed' => 'Changement de rôle',
        'soft_delete' => 'Suppression logique',
        'hard_delete' => 'Suppression définitive',
        'restore' => 'Restauration',
    ];

    private AuditLogModel $logs;

    public function __construct(AuditLogModel $logs)
    {
        $this->logs = $logs;
    }

    public function log(
        string $action,
        ?int $userId,
        ?string $actorEmail,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $details = null,
        ?string $ipAddress = null
    ): void {
        if (!array_key_exists($action, self::ACTIONS)) {
            return;
        }

        $this->logs->record([
            'user_id' => $userId,
            'actor_email' => $actorEmail !== null ? mb_substr(trim($actorEmail), 0, 254) : null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details !== null ? mb_substr(trim($details), 0, 500) : null,
            'ip_address' => $ipAddress !== null ? mb_substr(trim($ipAddress), 0, 45) : null,
        ]);
    }

    public static function recordFromSession(
        PDO $db,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $details = null
    ): void {
        $user = $_SESSION['user'] ?? [];
        $userId = isset($user['id']) ? (int) $user['id'] : null;
        $email = isset($user['email']) ? (string) $user['email'] : null;
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : null;

        (new self(new AuditLogModel($db)))->log($action, $userId, $email, $entityType, $entityId, $details, $ip);
    }

    public function listLogs(array $query = [], int $pageSize = 15): array
    {
        $action = (string) ($query['action'] ?? '');
        if (!array_key_exists($action, self::ACTIONS)) {
            $action = '';
        }

        $userId = filter_var($query['user_id'] ?? null, FILTER_VALIDATE_INT);
        $userId = ($userId !== false && $userId > 0) ? (int) $userId : null;

        $dateFrom = $this->isValidDate((string) ($query['date_from'] ?? '')) ? (string) $query['date_from'] : '';
        $dateTo = $this->isValidDate((string) ($query['date_to'] ?? '')) ? (string) $query['date_to'] : '';

        $filters = [
            'action' => $action,
            'user_id' => $userId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $pageSize = max(1, min($pageSize, 50));
        $total = $this->logs->countSearch($filters);
        $totalPages = max(1, (int) ceil($total / $pageSize));
        $parsedPage = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = max(1, min($parsedPage !== false && $parsedPage > 0 ? (int) $parsedPage : 1, $totalPages));

        return [
            'logs' => $this->logs->search($filters, $pageSize, ($page - 1) * $pageSize),
            'filters' => $filters,
            'actions' => self::ACTIONS,
            'page' => $page,
            'pageSize' => $pageSize,
            'total' => $total,
            'totalPages' => $totalPages,
        ];
    }

    private function isValidDate(string $value): bool
    {
        if ($value === '') {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}

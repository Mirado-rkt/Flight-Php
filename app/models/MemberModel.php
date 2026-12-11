<?php

namespace app\models;

use PDO;

class MemberModel extends BaseModel
{
    protected string $table = 'members';
    protected array $fillable = ['user_id', 'first_name', 'last_name', 'email', 'phone', 'address', 'registered_on', 'is_active'];
    protected bool $usesSoftDeletes = true;

    /** Trouve ou crée la fiche adhérent associée au compte connecté. */
    public function ensureForUser(array $user): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM members WHERE user_id = :user_id AND deleted_at IS NULL LIMIT 1'
        );
        $statement->execute(['user_id' => (int) $user['id']]);
        $member = $statement->fetch(PDO::FETCH_ASSOC);
        if ($member !== false) {
            if ((int) $member['is_active'] !== 1) {
                throw new \RuntimeException('La fiche adhérent associée à ce compte est inactive.');
            }
            return $member;
        }

        $statement = $this->db->prepare(
            'SELECT * FROM members WHERE email = :email COLLATE NOCASE AND deleted_at IS NULL LIMIT 1'
        );
        $statement->execute(['email' => $user['email']]);
        $member = $statement->fetch(PDO::FETCH_ASSOC);
        if ($member !== false) {
            if ($member['user_id'] !== null && (int) $member['user_id'] !== (int) $user['id']) {
                throw new \RuntimeException('Cette fiche adhérent est liée à un autre compte.');
            }
            if ((int) $member['is_active'] !== 1) {
                throw new \RuntimeException('La fiche adhérent associée à ce compte est inactive.');
            }
            $link = $this->db->prepare('UPDATE members SET user_id = :user_id WHERE id = :id AND user_id IS NULL');
            $link->execute(['user_id' => (int) $user['id'], 'id' => (int) $member['id']]);
            $member['user_id'] = (int) $user['id'];
            return $member;
        }

        $existingEmail = $this->db->prepare(
            'SELECT id FROM members WHERE email = :email COLLATE NOCASE LIMIT 1'
        );
        $existingEmail->execute(['email' => $user['email']]);
        $memberEmail = $existingEmail->fetchColumn() === false ? $user['email'] : null;

        $parts = preg_split('/\s+/', trim((string) $user['full_name']), 2);
        $firstName = $parts[0] ?? 'Adhérent';
        $lastName = $parts[1] ?? $firstName;
        $memberId = $this->create([
            'user_id' => (int) $user['id'],
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $memberEmail,
            'registered_on' => date('Y-m-d'),
            'is_active' => 1,
        ]);

        return $this->findById($memberId);
    }

    /** Recherche par nom, prénom, adresse e-mail ou téléphone, avec filtre statut et tri serveur. */
    public function search(
        string $term = '',
        ?int $isActive = null,
        string $sort = 'last_name',
        string $dir = 'asc',
        int $limit = 10,
        int $offset = 0
    ): array {
        $limit = max(1, min($limit, 500));
        $offset = max(0, $offset);

        $sortMap = [
            'last_name' => 'last_name',
            'email' => 'email',
            'registered_on' => 'registered_on',
            'is_active' => 'is_active',
        ];
        $orderColumn = $sortMap[$sort] ?? 'last_name';
        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $where = 'deleted_at IS NULL AND (first_name LIKE :first_name OR last_name LIKE :last_name OR email LIKE :email OR phone LIKE :phone)';
        $like = '%' . $term . '%';
        $params = ['first_name' => $like, 'last_name' => $like, 'email' => $like, 'phone' => $like];
        if ($isActive !== null) {
            $where .= ' AND is_active = :is_active';
            $params['is_active'] = $isActive;
        }

        $statement = $this->db->prepare(
            "SELECT * FROM members
             WHERE {$where}
             ORDER BY {$orderColumn} {$direction}, first_name ASC
             LIMIT {$limit} OFFSET {$offset}"
        );
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Historique des commandes utilisé par la fiche d'un client. */
    public function ordersWithCounts(int $memberId): array
    {
        $statement = $this->db->prepare(
            'SELECT o.*, u.full_name AS user_name, COUNT(ol.id) AS line_count
             FROM orders o
             JOIN users u ON u.id = o.user_id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.member_id = :member_id AND o.deleted_at IS NULL
             GROUP BY o.id
             ORDER BY o.ordered_at DESC, o.id DESC'
        );
        $statement->execute(['member_id' => $memberId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countSearchResults(string $term = '', ?int $isActive = null): int
    {
        $where = 'deleted_at IS NULL AND (first_name LIKE :first_name OR last_name LIKE :last_name OR email LIKE :email OR phone LIKE :phone)';
        $like = '%' . $term . '%';
        $params = ['first_name' => $like, 'last_name' => $like, 'email' => $like, 'phone' => $like];
        if ($isActive !== null) {
            $where .= ' AND is_active = :is_active';
            $params['is_active'] = $isActive;
        }

        $statement = $this->db->prepare("SELECT COUNT(*) FROM members WHERE {$where}");
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    /** Liste des adhérents actifs pour les formulaires de sélection. */
    public function allActive(): array
    {
        return $this->db->query(
            'SELECT id, first_name, last_name, email
             FROM members
             WHERE deleted_at IS NULL AND is_active = 1
             ORDER BY last_name, first_name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Vérifie si une adresse est déjà utilisée, y compris par une fiche archivée. */
    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM members WHERE email = :email COLLATE NOCASE';
        $params = ['email' => $email];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }
        $statement = $this->db->prepare($sql . ' LIMIT 1');
        $statement->execute($params);
        return $statement->fetchColumn() !== false;
    }
}

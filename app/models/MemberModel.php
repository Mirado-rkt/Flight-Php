<?php

namespace app\models;

use PDO;

class MemberModel extends BaseModel
{
    protected string $table = 'members';
    protected array $fillable = ['user_id', 'first_name', 'last_name', 'email', 'phone', 'address', 'registered_on', 'is_active'];
    protected bool $usesSoftDeletes = true;

    /** Recherche par nom, prénom, adresse e-mail ou téléphone. */
    public function search(string $term, int $limit = 100): array
    {
        $limit = max(1, min($limit, 500));
        $statement = $this->db->prepare(
            'SELECT * FROM members
             WHERE deleted_at IS NULL
               AND (first_name LIKE :term OR last_name LIKE :term OR email LIKE :term OR phone LIKE :term)
             ORDER BY last_name, first_name LIMIT ' . $limit
        );
        $statement->execute(['term' => '%' . $term . '%']);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Historique des prêts utilisé par la fiche d'un adhérent. */
    public function loansWithCounts(int $memberId): array
    {
        $statement = $this->db->prepare(
            'SELECT l.*, u.full_name AS handled_by_name, COUNT(ll.id) AS copy_count,
                    SUM(CASE WHEN ll.returned_at IS NULL THEN 1 ELSE 0 END) AS outstanding_count
             FROM loans l
             JOIN users u ON u.id = l.handled_by_user_id
             LEFT JOIN loan_lines ll ON ll.loan_id = l.id
             WHERE l.member_id = :member_id
             GROUP BY l.id
             ORDER BY l.borrowed_at DESC, l.id DESC'
        );
        $statement->execute(['member_id' => $memberId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

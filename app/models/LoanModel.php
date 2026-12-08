<?php

namespace app\models;

use PDO;

class LoanModel extends BaseModel
{
    protected string $table = 'loans';
    protected array $fillable = ['member_id', 'handled_by_user_id', 'borrowed_at', 'due_at', 'status', 'notes'];

    /** Emprunts d'un adhérent avec le nombre de livres et les informations de l'agent. */
    public function forMember(int $memberId): array
    {
        $statement = $this->db->prepare(
            'SELECT l.*, u.full_name AS handled_by_name, COUNT(ll.id) AS copy_count
             FROM loans l
             JOIN users u ON u.id = l.handled_by_user_id
             LEFT JOIN loan_lines ll ON ll.loan_id = l.id
             WHERE l.member_id = :member_id
             GROUP BY l.id
             ORDER BY l.borrowed_at DESC'
        );
        $statement->execute(['member_id' => $memberId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Emprunts ouverts dont la date de retour prévue est dépassée. */
    public function overdue(): array
    {
        return $this->db->query(
            "SELECT l.*, m.first_name, m.last_name
             FROM loans l
             JOIN members m ON m.id = l.member_id AND m.deleted_at IS NULL
             WHERE l.status = 'ouvert' AND l.due_at < date('now')
             ORDER BY l.due_at"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}

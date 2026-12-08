<?php

namespace app\models;

use PDO;

class LoanLineModel extends BaseModel
{
    protected string $table = 'loan_lines';
    protected array $fillable = ['loan_id', 'copy_id', 'returned_at', 'return_condition'];

    /** Détail des exemplaires d'un emprunt, avec titre et code d'inventaire. */
    public function forLoan(int $loanId): array
    {
        $statement = $this->db->prepare(
            'SELECT ll.*, cp.inventory_code, cp.status AS copy_status,
                    b.id AS book_id, b.title, b.author
             FROM loan_lines ll
             JOIN copies cp ON cp.id = ll.copy_id
             JOIN books b ON b.id = cp.book_id
             WHERE ll.loan_id = :loan_id
             ORDER BY b.title'
        );
        $statement->execute(['loan_id' => $loanId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Lignes des emprunts d'un adhérent, pour son espace personnel. */
    public function forMember(int $memberId): array
    {
        $statement = $this->db->prepare(
            'SELECT ll.loan_id, ll.returned_at, ll.return_condition,
                    cp.inventory_code, b.id AS book_id, b.title, b.author
             FROM loan_lines ll
             JOIN loans l ON l.id = ll.loan_id
             JOIN copies cp ON cp.id = ll.copy_id
             JOIN books b ON b.id = cp.book_id
             WHERE l.member_id = :member_id
             ORDER BY ll.loan_id DESC, b.title'
        );
        $statement->execute(['member_id' => $memberId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

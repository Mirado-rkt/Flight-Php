<?php

namespace app\services;

use app\models\BookModel;
use app\models\LoanLineModel;
use app\models\LoanModel;
use app\models\MemberModel;
use app\models\UserModel;
use PDO;
use Throwable;

/** Actions d'emprunt et de retour réservées au compte adhérent connecté. */
class BorrowingService
{
    private PDO $db;
    private UserModel $users;
    private MemberModel $members;
    private BookModel $books;
    private LoanModel $loans;
    private LoanLineModel $lines;

    public function __construct(
        PDO $db,
        UserModel $users,
        MemberModel $members,
        BookModel $books,
        LoanModel $loans,
        LoanLineModel $lines
    ) {
        $this->db = $db;
        $this->users = $users;
        $this->members = $members;
        $this->books = $books;
        $this->loans = $loans;
        $this->lines = $lines;
    }

    /** @return array{member: array, loans: array} */
    public function getMyLoans(int $userId): array
    {
        $user = $this->activeBorrower($userId);
        $member = $this->members->ensureForUser($user);
        $loans = $this->loans->forMember((int) $member['id']);
        $linesByLoan = [];
        foreach ($this->lines->forMember((int) $member['id']) as $line) {
            $linesByLoan[(int) $line['loan_id']][] = $line;
        }
        foreach ($loans as &$loan) {
            $loan['lines'] = $linesByLoan[(int) $loan['id']] ?? [];
        }
        unset($loan);

        return ['member' => $member, 'loans' => $loans];
    }

    /** Emprunte un exemplaire disponible depuis la fiche d'un livre. */
    public function borrow(int $userId, int $bookId, int $copyId): bool
    {
        $user = $this->activeBorrower($userId);
        $member = $this->members->ensureForUser($user);
        if ($this->books->findDetail($bookId) === null) {
            throw new \RuntimeException('Ce livre n’est plus disponible dans le catalogue.');
        }

        $this->db->beginTransaction();
        try {
            // La mise à jour conditionnelle empêche deux emprunts du même exemplaire.
            $claim = $this->db->prepare(
                "UPDATE copies SET status = 'emprunte'
                 WHERE id = :copy_id AND book_id = :book_id AND status = 'disponible'
                   AND EXISTS (SELECT 1 FROM books WHERE id = :book_id_check AND deleted_at IS NULL)"
            );
            $claim->execute([
                'copy_id' => $copyId,
                'book_id' => $bookId,
                'book_id_check' => $bookId,
            ]);
            if ($claim->rowCount() !== 1) {
                $this->db->rollBack();
                throw new \RuntimeException('Cet exemplaire vient d’être emprunté ou n’est pas disponible.');
            }

            $borrowedAt = date('Y-m-d');
            $dueAt = date('Y-m-d', strtotime('+14 days'));
            $loanId = $this->loans->create([
                'member_id' => (int) $member['id'],
                'handled_by_user_id' => $userId,
                'borrowed_at' => $borrowedAt,
                'due_at' => $dueAt,
                'status' => 'ouvert',
                'notes' => 'Emprunt effectué depuis l’espace adhérent.',
            ]);
            $this->lines->create([
                'loan_id' => $loanId,
                'copy_id' => $copyId,
                'returned_at' => null,
                'return_condition' => null,
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /** Retourne les exemplaires encore actifs d'un emprunt appartenant au compte. */
    public function returnLoan(int $userId, int $loanId): bool
    {
        $user = $this->activeBorrower($userId);
        $member = $this->members->ensureForUser($user);
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                "SELECT ll.copy_id FROM loan_lines ll
                 JOIN loans l ON l.id = ll.loan_id
                 WHERE l.id = :loan_id AND l.member_id = :member_id
                   AND l.status = 'ouvert' AND ll.returned_at IS NULL"
            );
            $statement->execute(['loan_id' => $loanId, 'member_id' => (int) $member['id']]);
            $copyIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
            if ($copyIds === []) {
                $this->db->rollBack();
                return false;
            }

            $markReturned = $this->db->prepare(
                "UPDATE loan_lines SET returned_at = date('now'), return_condition = 'bon'
                 WHERE loan_id = :loan_id AND returned_at IS NULL
                   AND loan_id IN (SELECT id FROM loans WHERE member_id = :member_id AND status = 'ouvert')"
            );
            $markReturned->execute(['loan_id' => $loanId, 'member_id' => (int) $member['id']]);
            $placeholders = implode(', ', array_fill(0, count($copyIds), '?'));
            $release = $this->db->prepare(
                "UPDATE copies SET status = 'disponible' WHERE status = 'emprunte' AND id IN ({$placeholders})"
            );
            $release->execute($copyIds);

            $finish = $this->db->prepare(
                "UPDATE loans SET status = 'termine'
                 WHERE id = :loan_id AND member_id = :member_id
                   AND NOT EXISTS (SELECT 1 FROM loan_lines WHERE loan_id = :loan_id_check AND returned_at IS NULL)"
            );
            $finish->execute([
                'loan_id' => $loanId,
                'member_id' => (int) $member['id'],
                'loan_id_check' => $loanId,
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function activeBorrower(int $userId): array
    {
        $user = $this->users->findById($userId);
        if ($user === null || (int) $user['is_active'] !== 1 || $user['role'] !== 'utilisateur') {
            throw new \RuntimeException('Cette action est réservée à un compte adhérent actif.');
        }
        return $user;
    }
}

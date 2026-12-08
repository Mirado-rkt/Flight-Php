<?php

namespace app\services;

use app\models\CopyModel;
use app\models\LoanLineModel;
use app\models\LoanModel;
use app\models\MemberModel;
use app\models\UserModel;
use DateTimeImmutable;
use PDO;
use Throwable;

class LoanService
{
    private PDO $db;
    private LoanModel $loans;
    private LoanLineModel $loanLines;
    private CopyModel $copies;
    private MemberModel $members;
    private UserModel $users;

    public function __construct(
        PDO $db,
        LoanModel $loans,
        LoanLineModel $loanLines,
        CopyModel $copies,
        MemberModel $members,
        UserModel $users
    ) {
        $this->db = $db;
        $this->loans = $loans;
        $this->loanLines = $loanLines;
        $this->copies = $copies;
        $this->members = $members;
        $this->users = $users;
    }

    /**
     * Valide et enregistre un emprunt avec ses exemplaires dans une transaction.
     *
     * @return array{id: ?int, errors: array<string, string>, data: array<string, mixed>}
     */
    public function create(array $input): array
    {
        $memberId = filter_var($input['member_id'] ?? null, FILTER_VALIDATE_INT);
        $handledByUserId = filter_var($input['handled_by_user_id'] ?? null, FILTER_VALIDATE_INT);
        $borrowedAtValue = $this->inputString($input, 'borrowed_at');
        $dueAtValue = $this->inputString($input, 'due_at');
        $notesValue = $this->inputString($input, 'notes');
        $borrowedAt = $borrowedAtValue ?? '';
        $dueAt = $dueAtValue ?? '';
        $notes = $notesValue ?? '';
        $rawCopyIds = $input['copy_ids'] ?? [];

        $copyIds = [];
        $invalidCopyId = false;
        if (is_array($rawCopyIds)) {
            foreach ($rawCopyIds as $rawId) {
                $parsed = filter_var($rawId, FILTER_VALIDATE_INT);
                if ($parsed !== false && $parsed > 0) {
                    $copyIds[] = (int) $parsed;
                } else {
                    $invalidCopyId = true;
                }
            }
            $copyIds = array_values(array_unique($copyIds));
        } else {
            $invalidCopyId = true;
        }

        $errors = [];

        if ($memberId === false || $memberId <= 0) {
            $errors['member_id'] = 'Veuillez sélectionner un adhérent.';
        } else {
            $member = $this->members->findById((int) $memberId);
            if ($member === null || (int) $member['is_active'] !== 1) {
                $errors['member_id'] = 'L’adhérent sélectionné est introuvable ou inactif.';
            }
        }

        if ($handledByUserId === false || $handledByUserId <= 0) {
            $errors['handled_by_user_id'] = 'Veuillez sélectionner l’agent en charge.';
        } else {
            $user = $this->users->findById((int) $handledByUserId);
            if (
                $user === null
                || (int) $user['is_active'] !== 1
                || !in_array($user['role'], ['gestionnaire', 'administrateur'], true)
            ) {
                $errors['handled_by_user_id'] = 'L’agent sélectionné est introuvable, inactif ou non autorisé.';
            }
        }

        $borrowedDate = $borrowedAtValue === null ? null : $this->parseDate($borrowedAt);
        if ($borrowedAtValue === null) {
            $errors['borrowed_at'] = 'La date d’emprunt doit être une valeur textuelle.';
        } elseif ($borrowedDate === null) {
            $errors['borrowed_at'] = 'La date d’emprunt est invalide (format AAAA-MM-JJ attendu).';
        }

        $dueDate = $dueAtValue === null ? null : $this->parseDate($dueAt);
        if ($dueAtValue === null) {
            $errors['due_at'] = 'La date de retour prévue doit être une valeur textuelle.';
        } elseif ($dueDate === null) {
            $errors['due_at'] = 'La date de retour prévue est invalide (format AAAA-MM-JJ attendu).';
        } elseif ($borrowedDate !== null && $dueDate < $borrowedDate) {
            $errors['due_at'] = 'La date de retour prévue doit être postérieure ou égale à la date d’emprunt.';
        }

        if ($invalidCopyId) {
            $errors['copy_ids'] = 'La sélection des exemplaires est invalide.';
        } elseif ($copyIds === []) {
            $errors['copy_ids'] = 'Veuillez sélectionner au moins un exemplaire disponible.';
        } else {
            $available = $this->copies->findAvailableByIds($copyIds);
            if (count($available) !== count($copyIds)) {
                $errors['copy_ids'] = 'Un ou plusieurs exemplaires sélectionnés ne sont plus disponibles.';
            }
        }

        if ($notesValue === null) {
            $errors['notes'] = 'Les notes doivent être une valeur textuelle.';
        } elseif ($notes !== '' && mb_strlen($notes) > 1000) {
            $errors['notes'] = 'Les notes ne doivent pas dépasser 1000 caractères.';
        }

        $data = [
            'member_id' => $memberId !== false ? (int) $memberId : null,
            'handled_by_user_id' => $handledByUserId !== false ? (int) $handledByUserId : null,
            'borrowed_at' => $borrowedAt,
            'due_at' => $dueAt,
            'copy_ids' => $copyIds,
            'notes' => $notes === '' ? null : $notes,
        ];

        if ($errors !== []) {
            return ['id' => null, 'errors' => $errors, 'data' => $data];
        }

        $this->db->beginTransaction();
        try {
            $loanId = $this->loans->create([
                'member_id' => $data['member_id'],
                'handled_by_user_id' => $data['handled_by_user_id'],
                'borrowed_at' => $data['borrowed_at'],
                'due_at' => $data['due_at'],
                'status' => 'ouvert',
                'notes' => $data['notes'],
            ]);

            foreach ($copyIds as $copyId) {
                $this->loanLines->create([
                    'loan_id' => $loanId,
                    'copy_id' => $copyId,
                    'returned_at' => null,
                    'return_condition' => null,
                ]);
            }

            $this->copies->markAsBorrowed($copyIds);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return ['id' => $loanId, 'errors' => [], 'data' => $data];
    }

    /** Supprime l'emprunt et libère les exemplaires qui n'avaient pas été rendus. */
    public function delete(int $loanId): bool
    {
        $this->db->beginTransaction();
        try {
            $loan = $this->loans->findById($loanId);
            if ($loan === null) {
                $this->db->rollBack();
                return false;
            }

            $statement = $this->db->prepare(
                'SELECT copy_id FROM loan_lines WHERE loan_id = :loan_id AND returned_at IS NULL'
            );
            $statement->execute(['loan_id' => $loanId]);
            $activeCopyIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));

            if ($activeCopyIds !== []) {
                $placeholders = implode(', ', array_fill(0, count($activeCopyIds), '?'));
                $release = $this->db->prepare(
                    "UPDATE copies SET status = 'disponible' WHERE status = 'emprunte' AND id IN ({$placeholders})"
                );
                $release->execute($activeCopyIds);
            }

            // Effacement explicite pour rester correct même si SQLite n'a pas activé les FK.
            $deleteLines = $this->db->prepare('DELETE FROM loan_lines WHERE loan_id = :loan_id');
            $deleteLines->execute(['loan_id' => $loanId]);
            $deleted = $this->loans->delete($loanId);
            if (!$deleted) {
                throw new \RuntimeException('La suppression de l’emprunt a échoué.');
            }

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date;
    }

    private function inputString(array $input, string $key): ?string
    {
        if (!array_key_exists($key, $input)) {
            return '';
        }

        return is_string($input[$key]) ? trim($input[$key]) : null;
    }
}

<?php

namespace app\services;

use app\models\MemberModel;

class MemberService
{
    private MemberModel $members;
    private int $pageSize;

    public function __construct(MemberModel $members, int $pageSize = 10)
    {
        $this->members = $members;
        $this->pageSize = max(1, min($pageSize, 50));
    }

    /** Prépare les clients, filtres, tri serveur et pagination. */
    public function listMembers(
        string $search = '',
        int $page = 1,
        ?int $isActive = null,
        string $sort = 'last_name',
        string $dir = 'asc'
    ): array {
        $search = trim($search);
        $allowedSorts = ['last_name', 'email', 'registered_on', 'is_active'];
        $sort = in_array($sort, $allowedSorts, true) ? $sort : 'last_name';
        $dir = strtolower($dir) === 'desc' ? 'desc' : 'asc';
        $isActive = ($isActive === 0 || $isActive === 1) ? $isActive : null;

        $total = $this->members->countSearchResults($search, $isActive);
        $totalPages = max(1, (int) ceil($total / $this->pageSize));
        $page = max(1, min($page, $totalPages));

        return [
            'items' => $this->members->search($search, $isActive, $sort, $dir, $this->pageSize, ($page - 1) * $this->pageSize),
            'search' => $search,
            'statusFilter' => $isActive,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'pageSize' => $this->pageSize,
            'total' => $total,
            'totalPages' => $totalPages,
        ];
    }

    /** Valide et crée une fiche adhérent. */
    public function create(array $input): array
    {
        return $this->save($input, null);
    }

    /** Valide et modifie une fiche adhérent. */
    public function update(int $id, array $input): array
    {
        return $this->save($input, $id);
    }

    /** Archive l'adhérent afin de conserver son historique d'emprunts. */
    public function delete(int $id): bool
    {
        return $this->members->softDelete($id);
    }

    public function purge(int $id): bool
    {
        $member = $this->members->findIncludingDeletedById($id);
        return $member !== null && $member['deleted_at'] !== null && $this->members->delete($id);
    }

    public function restore(int $id): bool { return $this->members->restore($id); }

    private function save(array $input, ?int $id): array
    {
        $fields = ['first_name', 'last_name', 'email', 'phone', 'address', 'registered_on', 'is_active'];
        $data = [];
        $errors = [];
        foreach ($fields as $field) {
            $value = $input[$field] ?? '';
            if (!is_string($value)) {
                $errors[$field] = 'Valeur invalide.';
                $data[$field] = '';
                continue;
            }
            $data[$field] = trim($value);
        }

        foreach (['first_name' => 'prénom', 'last_name' => 'nom'] as $field => $label) {
            if (($data[$field] ?? '') === '') {
                $errors[$field] = 'Le ' . $label . ' est obligatoire.';
            } elseif (mb_strlen($data[$field]) > 100) {
                $errors[$field] = 'Cette valeur ne doit pas dépasser 100 caractères.';
            }
        }

        $email = $data['email'] ?? '';
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254)) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide (254 caractères maximum).';
        } elseif ($email !== '' && $this->members->emailExists($email, $id)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        foreach (['phone' => 30, 'address' => 500] as $field => $maxLength) {
            if (($data[$field] ?? '') !== '' && mb_strlen($data[$field]) > $maxLength) {
                $errors[$field] = 'Cette valeur ne doit pas dépasser ' . $maxLength . ' caractères.';
            }
        }

        $date = $data['registered_on'] ?? '';
        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            $errors['registered_on'] = 'Veuillez saisir une date valide.';
        }

        if (!in_array($data['is_active'] ?? '', ['0', '1'], true)) {
            $errors['is_active'] = 'Veuillez choisir un statut valide.';
        } else {
            $data['is_active'] = (int) $data['is_active'];
        }

        $data['email'] = ($data['email'] ?? '') === '' ? null : $data['email'];
        $data['phone'] = ($data['phone'] ?? '') === '' ? null : $data['phone'];
        $data['address'] = ($data['address'] ?? '') === '' ? null : $data['address'];

        if ($errors !== []) {
            return ['id' => null, 'errors' => $errors, 'data' => $data];
        }

        if ($id === null) {
            $id = $this->members->create($data);
        } else {
            $this->members->update($id, $data);
        }

        return ['id' => $id, 'errors' => [], 'data' => $data];
    }
}

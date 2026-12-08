<?php

namespace app\services;

use app\models\UserModel;

class UserService
{
    private UserModel $users;

    public function __construct(UserModel $users)
    {
        $this->users = $users;
    }

    /**
     * Valide et modifie un compte utilisateur existant.
     *
     * @return array{id: ?int, errors: array<string, string>, data: array<string, mixed>}
     */
    public function update(int $id, array $input): array
    {
        $fullName = $this->inputString($input, 'full_name');
        $email = $this->inputString($input, 'email');
        $role = $this->inputString($input, 'role');
        $password = $this->inputRawString($input, 'password');
        $passwordConfirmation = $this->inputRawString($input, 'password_confirmation');
        $activeValue = $input['is_active'] ?? null;
        $errors = [];

        if ($fullName === null || trim($fullName) === '') {
            $errors['full_name'] = 'Le nom complet est obligatoire.';
        } elseif (mb_strlen(trim($fullName)) > 150) {
            $errors['full_name'] = 'Le nom complet ne doit pas dépasser 150 caractères.';
        }

        if ($email === null || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        } elseif (strlen(trim($email)) > 254) {
            $errors['email'] = 'L’adresse e-mail ne doit pas dépasser 254 caractères.';
        } elseif ($this->users->findByEmail(trim($email), $id) !== null) {
            $errors['email'] = 'Un compte avec cette adresse e-mail existe déjà.';
        }

        $allowedRoles = ['utilisateur', 'gestionnaire', 'administrateur'];
        if ($role === null || !in_array($role, $allowedRoles, true)) {
            $errors['role'] = 'Veuillez choisir un rôle valide.';
        }

        if (!in_array($activeValue, ['0', '1', 0, 1], true)) {
            $errors['is_active'] = 'Veuillez choisir un statut valide.';
        }

        if ($password === null || $passwordConfirmation === null) {
            $errors['password'] = 'Le mot de passe doit être une valeur textuelle.';
        } elseif ($password !== '' || $passwordConfirmation !== '') {
            if (strlen($password) < 8) {
                $errors['password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            } elseif (strlen($password) > 4096) {
                $errors['password'] = 'Le nouveau mot de passe est trop long.';
            } elseif ($password !== $passwordConfirmation) {
                $errors['password_confirmation'] = 'La confirmation du mot de passe ne correspond pas.';
            }
        }

        $data = [
            'full_name' => $fullName === null ? '' : trim($fullName),
            'email' => $email === null ? '' : trim($email),
            'role' => $role ?? '',
            'is_active' => in_array($activeValue, ['0', '1', 0, 1], true) ? (int) $activeValue : 1,
        ];

        if ($errors !== []) {
            return ['id' => null, 'errors' => $errors, 'data' => $data];
        }

        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $this->users->update($id, $data);

        return ['id' => $id, 'errors' => [], 'data' => $data];
    }

    /** Désactive le compte en conservant les références de l'historique des prêts. */
    public function delete(int $id): bool
    {
        $user = $this->users->findById($id);
        if ($user === null) {
            return false;
        }
        if ((int) $user['is_active'] === 0) {
            return true;
        }

        return $this->users->update($id, ['is_active' => 0]);
    }

    private function inputString(array $input, string $key): ?string
    {
        if (!array_key_exists($key, $input)) {
            return '';
        }

        return is_string($input[$key]) ? trim($input[$key]) : null;
    }

    private function inputRawString(array $input, string $key): ?string
    {
        if (!array_key_exists($key, $input)) {
            return '';
        }

        return is_string($input[$key]) ? $input[$key] : null;
    }
}

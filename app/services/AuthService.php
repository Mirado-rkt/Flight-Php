<?php

namespace app\services;

use app\models\UserModel;
use InvalidArgumentException;

class AuthService
{
    private UserModel $users;

    public function __construct(UserModel $users)
    {
        $this->users = $users;
    }

    public function register(string $name, string $email, string $password, string $confirmation): array
    {
        $name = trim($name);
        $email = trim($email);
        if ($name === '' || strlen($name) > 120) {
            throw new InvalidArgumentException('Saisissez un nom complet (120 caractères maximum).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw new InvalidArgumentException('Saisissez une adresse e-mail valide.');
        }
        if (strlen($password) < 8 || strlen($password) > 4096) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }
        if ($password !== $confirmation) {
            throw new InvalidArgumentException('Les deux mots de passe ne correspondent pas.');
        }
        if ($this->users->findByEmail($email) !== null) {
            throw new InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');
        }

        $id = $this->users->createAccount($name, $email, $password, 'utilisateur');
        return ['id' => $id, 'full_name' => $name, 'email' => $email, 'role' => 'utilisateur', 'email_verified_at' => null, 'pending_email' => null];
    }

    public function authenticate(string $email, string $password): ?array
    {
        return $this->users->verifyPassword(trim($email), $password);
    }

    /** Connexion démo, disponible uniquement hors production. */
    public function authenticateDemo(string $role, array $accounts, string $password): ?array
    {
        if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)
            || empty($accounts[$role]) || !filter_var($accounts[$role], FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        return $this->authenticate($accounts[$role], $password);
    }
}

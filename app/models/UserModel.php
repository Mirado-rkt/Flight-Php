<?php

namespace app\models;

use InvalidArgumentException;
use PDO;

class UserModel extends BaseModel
{
    protected string $table = 'users';
    protected array $fillable = ['full_name', 'email', 'password_hash', 'role', 'is_active'];

    /** Recherche d'un compte par e-mail, sans distinction de casse. */
    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE email = :email COLLATE NOCASE LIMIT 1');
        $statement->execute(['email' => trim($email)]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /** Crée un compte en hachant le mot de passe avant stockage. */
    public function createAccount(string $fullName, string $email, string $password, string $role): int
    {
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        return $this->create([
            'full_name' => trim($fullName),
            'email' => trim($email),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'is_active' => 1,
        ]);
    }

    /** Vérifie un mot de passe sans jamais le comparer au hachage en clair. */
    public function verifyPassword(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if ($user === null || (int) $user['is_active'] !== 1 || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    /** Change le mot de passe après validation par l'appelant. */
    public function changePassword(int $id, string $newPassword): bool
    {
        if (strlen($newPassword) < 8) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        return $this->update($id, ['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)]);
    }
}

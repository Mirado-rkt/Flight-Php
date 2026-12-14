<?php

namespace app\models;

use InvalidArgumentException;
use PDO;

class UserModel extends BaseModel
{
    protected string $table = 'users';
    protected array $fillable = ['full_name', 'email', 'password_hash', 'role', 'is_active', 'email_verified_at'];

    /** Recherche d'un compte par e-mail, sans distinction de casse. */
    public function findByEmail(string $email, ?int $exceptId = null): ?array
    {
        $sql = 'SELECT * FROM users WHERE email = :email COLLATE NOCASE';
        $parameters = ['email' => trim($email)];
        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
            $parameters['except_id'] = $exceptId;
        }
        $statement = $this->db->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);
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
            'email_verified_at' => null,
        ]);
    }

    /** Vérifie un mot de passe sans jamais le comparer au hachage en clair. */
    public function verifyPassword(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if ($user === null || (int) $user['is_active'] !== 1 || empty($user['email_verified_at']) || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    /** Liste des agents actifs pouvant gérer un emprunt, triés par nom. */
    public function allActive(): array
    {
        return $this->db->query(
            'SELECT id, full_name, email, role
             FROM users
             WHERE is_active = 1 AND role IN (\'gestionnaire\', \'administrateur\')
             ORDER BY CASE role WHEN \'gestionnaire\' THEN 0 WHEN \'administrateur\' THEN 1 ELSE 2 END, full_name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Liste des comptes sans exposer les hachages de mots de passe. */
    public function allForManagement(): array
    {
        return $this->db->query(
            'SELECT id, full_name, email, role, is_active, created_at
             FROM users ORDER BY full_name, id'
        )->fetchAll(PDO::FETCH_ASSOC);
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

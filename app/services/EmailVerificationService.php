<?php

namespace app\services;

use PDO;

class EmailVerificationService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $columns = $this->db->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC);
        $hasVerificationColumn = false;
        foreach ($columns as $column) {
            if ($column['name'] === 'email_verified_at') {
                $hasVerificationColumn = true;
                break;
            }
        }
        if (!$hasVerificationColumn) {
            $this->db->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
            $this->db->exec('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP');
        }
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS email_verification_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                email TEXT NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                purpose TEXT NOT NULL CHECK (purpose IN ('registration', 'change')),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )"
        );
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_email_verification_token_hash ON email_verification_tokens(token_hash)');
    }

    public function issue(int $userId, string $email, string $purpose): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->prepare('DELETE FROM email_verification_tokens WHERE user_id = :user_id AND purpose = :purpose')
            ->execute(['user_id' => $userId, 'purpose' => $purpose]);
        $statement = $this->db->prepare(
            "INSERT INTO email_verification_tokens (user_id, email, token_hash, expires_at, purpose)
             VALUES (:user_id, :email, :token_hash, datetime('now', '+24 hours'), :purpose)"
        );
        $statement->execute([
            'user_id' => $userId, 'email' => trim($email),
            'token_hash' => hash('sha256', $token), 'purpose' => $purpose,
        ]);
        return '/verifier-email?token=' . urlencode($token);
    }

    public function resend(string $email): ?string
    {
        $statement = $this->db->prepare(
            'SELECT id, email, email_verified_at FROM users WHERE email = :email COLLATE NOCASE LIMIT 1'
        );
        $statement->execute(['email' => trim($email)]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        if ($user === false || !empty($user['email_verified_at'])) {
            return null;
        }
        return $this->issue((int) $user['id'], $user['email'], 'registration');
    }

    public function requestEmailChange(int $userId, string $email): string
    {
        return $this->issue($userId, $email, 'change');
    }

    public function verify(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                "SELECT id, user_id, email, purpose FROM email_verification_tokens
                 WHERE token_hash = :token_hash AND expires_at > CURRENT_TIMESTAMP LIMIT 1"
            );
            $statement->execute(['token_hash' => hash('sha256', $token)]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                $this->db->commit();
                return null;
            }
            if ($row['purpose'] === 'change') {
                $update = $this->db->prepare(
                    'UPDATE users SET email = :email, email_verified_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
                );
                $update->execute(['email' => $row['email'], 'id' => $row['user_id']]);
            } else {
                $update = $this->db->prepare('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE id = :id');
                $update->execute(['id' => $row['user_id']]);
            }
            $this->db->prepare('DELETE FROM email_verification_tokens WHERE id = :id')->execute(['id' => $row['id']]);
            $this->db->commit();
            return ['user_id' => (int) $row['user_id'], 'email' => $row['email'], 'purpose' => $row['purpose']];
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}

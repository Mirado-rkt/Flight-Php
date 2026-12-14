<?php

namespace app\services;

use PDO;

class PasswordResetService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS password_reset_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )'
        );
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS password_reset_requests (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email_hash TEXT NOT NULL,
                requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_hash ON password_reset_tokens(token_hash)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_password_reset_requests_email_time ON password_reset_requests(email_hash, requested_at)');
    }

    /** Returns a development-only delivery URL, or null when no link should be issued. */
    public function request(string $email): ?string
    {
        $emailHash = hash('sha256', mb_strtolower(trim($email), 'UTF-8'));
        $this->db->prepare("DELETE FROM password_reset_requests WHERE requested_at < datetime('now', '-1 day')")
            ->execute();
        $count = $this->db->prepare(
            "SELECT COUNT(*) FROM password_reset_requests
             WHERE email_hash = :email_hash AND requested_at >= datetime('now', '-1 hour')"
        );
        $count->execute(['email_hash' => $emailHash]);
        $limited = (int) $count->fetchColumn() >= 3;
        $this->db->prepare('INSERT INTO password_reset_requests (email_hash) VALUES (:email_hash)')
            ->execute(['email_hash' => $emailHash]);
        if ($limited) {
            return null;
        }

        $statement = $this->db->prepare(
            'SELECT id FROM users WHERE email = :email COLLATE NOCASE AND is_active = 1 LIMIT 1'
        );
        $statement->execute(['email' => trim($email)]);
        $userId = $statement->fetchColumn();
        if ($userId === false) {
            return null;
        }

        $rawToken = bin2hex(random_bytes(32));
        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM password_reset_tokens WHERE user_id = :user_id')->execute(['user_id' => $userId]);
            $insert = $this->db->prepare(
                "INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, datetime('now', '+1 hour'))"
            );
            $insert->execute(['user_id' => $userId, 'token_hash' => hash('sha256', $rawToken)]);
            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return '/reinitialiser-mot-de-passe?token=' . urlencode($rawToken);
    }

    public function consume(string $rawToken, string $password): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                "SELECT id, user_id FROM password_reset_tokens
                 WHERE token_hash = :token_hash AND expires_at > CURRENT_TIMESTAMP LIMIT 1"
            );
            $statement->execute(['token_hash' => hash('sha256', $rawToken)]);
            $token = $statement->fetch(PDO::FETCH_ASSOC);
            if ($token === false) {
                $this->db->commit();
                return false;
            }

            $update = $this->db->prepare(
                'UPDATE users SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP WHERE id = :user_id'
            );
            $update->execute([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'user_id' => $token['user_id'],
            ]);
            $delete = $this->db->prepare('DELETE FROM password_reset_tokens WHERE id = :id');
            $delete->execute(['id' => $token['id']]);
            $consumed = $delete->rowCount() === 1;
            $this->db->commit();
            return $consumed;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}

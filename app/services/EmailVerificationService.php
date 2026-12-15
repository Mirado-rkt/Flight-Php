<?php

namespace app\services;

use app\models\UserModel;
use PDO;

class EmailVerificationService
{
    private PDO $db;
    private UserModel $users;

    public function __construct(PDO $db, UserModel $users)
    {
        $this->db = $db;
        $this->users = $users;
    }

    /** Crée un jeton de vérification (valide 24h) pour une adresse cible et retourne l'URL relative. */
    public function createToken(int $userId, string $targetEmail): string
    {
        $targetEmail = trim($targetEmail);
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        $this->db->prepare('DELETE FROM email_verification_tokens WHERE user_id = :user_id')
            ->execute(['user_id' => $userId]);

        $this->db->prepare(
            "INSERT INTO email_verification_tokens (user_id, target_email, token_hash, expires_at)
             VALUES (:user_id, :target_email, :token_hash, datetime('now', '+24 hours'))"
        )->execute([
            'user_id' => $userId,
            'target_email' => $targetEmail,
            'token_hash' => $tokenHash,
        ]);

        $link = '/verifier-email?token=' . urlencode($plainToken);
        $this->logSimulatedEmail($targetEmail, $link);

        return $link;
    }

    /**
     * Valide le jeton : confirme l'adresse d'inscription ou applique le changement d'adresse en attente.
     *
     * @return array{ok: bool, error: ?string, user: ?array}
     */
    public function verifyToken(string $plainToken): array
    {
        $plainToken = trim($plainToken);
        if ($plainToken === '') {
            return ['ok' => false, 'error' => 'Lien de vérification invalide.', 'user' => null];
        }

        $statement = $this->db->prepare(
            "SELECT id, user_id, target_email
             FROM email_verification_tokens
             WHERE token_hash = :token_hash AND expires_at > datetime('now')
             LIMIT 1"
        );
        $statement->execute(['token_hash' => hash('sha256', $plainToken)]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return ['ok' => false, 'error' => 'Ce lien de vérification est invalide ou a expiré.', 'user' => null];
        }

        $userId = (int) $row['user_id'];
        $targetEmail = trim((string) $row['target_email']);
        $user = $this->users->findById($userId);

        if ($user === null || (int) $user['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'Compte introuvable ou désactivé.', 'user' => null];
        }

        $isEmailChange = strcasecmp($targetEmail, (string) $user['email']) !== 0;
        if ($isEmailChange && $this->users->findByEmail($targetEmail, $userId) !== null) {
            $this->db->prepare('DELETE FROM email_verification_tokens WHERE id = :id')->execute(['id' => (int) $row['id']]);
            return ['ok' => false, 'error' => 'Cette nouvelle adresse e-mail est déjà utilisée par un autre compte.', 'user' => null];
        }

        $this->db->beginTransaction();
        try {
            if ($isEmailChange) {
                $this->db->prepare(
                    'UPDATE users
                     SET email = :email, pending_email = NULL, email_verified_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id'
                )->execute(['email' => $targetEmail, 'id' => $userId]);

                $memberCheck = $this->db->prepare('SELECT id FROM members WHERE email = :email COLLATE NOCASE AND (user_id IS NULL OR user_id != :uid) LIMIT 1');
                $memberCheck->execute(['email' => $targetEmail, 'uid' => $userId]);
                if ($memberCheck->fetchColumn() === false) {
                    $this->db->prepare('UPDATE members SET email = :email WHERE user_id = :uid')
                        ->execute(['email' => $targetEmail, 'uid' => $userId]);
                }
            } else {
                $this->db->prepare(
                    'UPDATE users
                     SET pending_email = NULL, email_verified_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id'
                )->execute(['id' => $userId]);
            }

            $this->db->prepare('DELETE FROM email_verification_tokens WHERE id = :id')->execute(['id' => (int) $row['id']]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $updated = $this->users->findById($userId);
        if ($updated !== null) {
            unset($updated['password_hash']);
        }

        return ['ok' => true, 'error' => null, 'user' => $updated];
    }

    private function logSimulatedEmail(string $to, string $link): void
    {
        $logDir = __DIR__ . '/../log';
        if (is_dir($logDir)) {
            $line = sprintf("[%s] VERIFICATION EMAIL TO %s : %s\n", date('c'), $to, $link);
            @file_put_contents($logDir . '/mail.log', $line, FILE_APPEND);
        }
    }
}

<?php

namespace app\services;

use PDO;

class UserPreferenceService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec("CREATE TABLE IF NOT EXISTS user_preferences (user_id INTEGER PRIMARY KEY, language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')), notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE)");
    }

    public function get(int $userId): array
    {
        $statement = $this->db->prepare('SELECT language, notifications_enabled FROM user_preferences WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);
        $preferences = $statement->fetch(PDO::FETCH_ASSOC);
        return $preferences ?: ['language' => 'fr', 'notifications_enabled' => 1];
    }

    public function save(int $userId, string $language, bool $notificationsEnabled): void
    {
        $statement = $this->db->prepare('INSERT INTO user_preferences (user_id, language, notifications_enabled) VALUES (:user_id, :language, :enabled) ON CONFLICT(user_id) DO UPDATE SET language = excluded.language, notifications_enabled = excluded.notifications_enabled');
        $statement->execute(['user_id' => $userId, 'language' => $language, 'enabled' => $notificationsEnabled ? 1 : 0]);
    }
}

<?php

namespace app\models;

use PDO;

class MemberModel extends BaseModel
{
    protected string $table = 'members';
    protected array $fillable = ['user_id', 'first_name', 'last_name', 'email', 'phone', 'address', 'registered_on', 'is_active'];
    protected bool $usesSoftDeletes = true;

    /** Recherche par nom, prénom, adresse e-mail ou téléphone. */
    public function search(string $term, int $limit = 100): array
    {
        $limit = max(1, min($limit, 500));
        $statement = $this->db->prepare(
            'SELECT * FROM members
             WHERE deleted_at IS NULL
               AND (first_name LIKE :term OR last_name LIKE :term OR email LIKE :term OR phone LIKE :term)
             ORDER BY last_name, first_name LIMIT ' . $limit
        );
        $statement->execute(['term' => '%' . $term . '%']);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

<?php

namespace app\models;

use PDO;

class CategoryModel extends BaseModel
{
    protected string $table = 'categories';
    protected array $fillable = ['name', 'description'];
    protected bool $usesSoftDeletes = true;

    /** Liste des catégories actives triées par nom. */
    public function allActive(): array
    {
        return $this->db->query(
            'SELECT * FROM categories WHERE deleted_at IS NULL ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Liste des catégories actives avec le nombre de livres associés. */
    public function allActiveWithBookCount(): array
    {
        return $this->db->query(
            'SELECT c.*, COUNT(b.id) AS book_count
             FROM categories c
             LEFT JOIN books b ON b.category_id = c.id AND b.deleted_at IS NULL
             WHERE c.deleted_at IS NULL
             GROUP BY c.id
             ORDER BY c.name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Recherche une catégorie par nom (insensible à la casse). */
    public function findByName(string $name): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM categories WHERE name = :name COLLATE NOCASE LIMIT 1');
        $statement->execute(['name' => trim($name)]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }
}

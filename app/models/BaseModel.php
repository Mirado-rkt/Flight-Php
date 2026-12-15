<?php

namespace app\models;

use InvalidArgumentException;
use PDO;

/** Fonctions SQL communes aux modèles de l'application. */
abstract class BaseModel
{
    protected PDO $db;
    protected string $table;
    protected array $fillable = [];
    protected bool $usesSoftDeletes = false;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** @return array<int, array<string, mixed>> */
    public function all(int $limit = 100, int $offset = 0): array
    {
        $limit = max(1, min($limit, 500));
        $offset = max(0, $offset);
        $where = $this->usesSoftDeletes ? ' WHERE deleted_at IS NULL' : '';
        $sql = "SELECT * FROM {$this->table}{$where} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $where = 'id = :id';
        if ($this->usesSoftDeletes) {
            $where .= ' AND deleted_at IS NULL';
        }

        $statement = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$where} LIMIT 1");
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /** Trouve aussi les lignes archivées, uniquement pour les opérations de restauration/purge. */
    public function findIncludingDeletedById(int $id): ?array
    {
        $statement = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /** Liste les lignes archivées pour la corbeille. */
    public function archived(int $limit = 500): array
    {
        if (!$this->usesSoftDeletes) {
            throw new InvalidArgumentException("La table {$this->table} ne prend pas en charge l'archivage.");
        }
        $limit = max(1, min($limit, 1000));
        $statement = $this->db->query("SELECT * FROM {$this->table} WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT {$limit}");
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Insère une ligne et retourne son identifiant. */
    public function create(array $data): int
    {
        $data = $this->validatedData($data);
        if ($data === []) {
            throw new InvalidArgumentException('Aucune donnée à enregistrer.');
        }

        $columns = array_keys($data);
        $quotedColumns = implode(', ', $columns);
        $placeholders = implode(', ', array_map(static function ($column) {
            return ':' . $column;
        }, $columns));

        $statement = $this->db->prepare("INSERT INTO {$this->table} ({$quotedColumns}) VALUES ({$placeholders})");
        $statement->execute($data);

        return (int) $this->db->lastInsertId();
    }

    /** Modifie une ligne. Retourne true si une ligne a été modifiée. */
    public function update(int $id, array $data): bool
    {
        $data = $this->validatedData($data);
        if ($data === []) {
            throw new InvalidArgumentException('Aucune donnée à modifier.');
        }

        $sets = [];
        foreach ($data as $column => $value) {
            $sets[] = $column . ' = :' . $column;
        }
        if ($this->table === 'users') {
            $sets[] = 'updated_at = CURRENT_TIMESTAMP';
        }

        $data['__id'] = $id;
        $where = 'id = :__id';
        if ($this->usesSoftDeletes) {
            $where .= ' AND deleted_at IS NULL';
        }

        $statement = $this->db->prepare("UPDATE {$this->table} SET " . implode(', ', $sets) . " WHERE {$where}");
        $statement->execute($data);

        return $statement->rowCount() > 0;
    }

    /** Suppression définitive ; les clés étrangères peuvent la refuser. */
    public function delete(int $id): bool
    {
        $statement = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /** Suppression logique pour les entités qui possèdent deleted_at. */
    public function softDelete(int $id): bool
    {
        if (!$this->usesSoftDeletes) {
            throw new InvalidArgumentException("La table {$this->table} ne prend pas en charge la suppression logique.");
        }

        $statement = $this->db->prepare("UPDATE {$this->table} SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL");
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /** Restores only the selected archived record. */
    public function restore(int $id): bool
    {
        if (!$this->usesSoftDeletes) {
            throw new InvalidArgumentException("La table {$this->table} ne prend pas en charge l'archivage.");
        }
        $statement = $this->db->prepare("UPDATE {$this->table} SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL");
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    protected function validatedData(array $data): array
    {
        foreach (array_keys($data) as $column) {
            if (!in_array($column, $this->fillable, true)) {
                throw new InvalidArgumentException("Attribut non modifiable : {$column}.");
            }
        }

        return $data;
    }
}

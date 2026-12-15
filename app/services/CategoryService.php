<?php

namespace app\services;

use app\models\CategoryModel;

class CategoryService
{
    private CategoryModel $categories;

    public function __construct(CategoryModel $categories)
    {
        $this->categories = $categories;
    }

    /**
     * Valide et crée une catégorie.
     *
     * @return array{id: ?int, errors: array<string, string>, data: array<string, ?string>}
     */
    public function create(array $input): array
    {
        $nameValue = $this->inputString($input, 'name');
        $descriptionValue = $this->inputString($input, 'description');
        $name = $nameValue ?? '';
        $description = $descriptionValue ?? '';
        $errors = [];

        if ($nameValue === null) {
            $errors['name'] = 'Le nom doit être une valeur textuelle.';
        } elseif ($name === '') {
            $errors['name'] = 'Le nom de la catégorie est obligatoire.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
        } elseif ($this->categories->findByName($name) !== null) {
            $errors['name'] = 'Une catégorie avec ce nom existe déjà.';
        }

        if ($descriptionValue === null) {
            $errors['description'] = 'La description doit être une valeur textuelle.';
        } elseif ($description !== '' && mb_strlen($description) > 1000) {
            $errors['description'] = 'La description ne doit pas dépasser 1000 caractères.';
        }

        $data = [
            'name' => $name,
            'description' => $description === '' ? null : $description,
        ];

        if ($errors !== []) {
            return ['id' => null, 'errors' => $errors, 'data' => $data];
        }

        $id = $this->categories->create($data);

        return ['id' => $id, 'errors' => [], 'data' => $data];
    }

    public function delete(int $id): bool
    {
        return $this->categories->softDelete($id);
    }

    public function purge(int $id): bool
    {
        $category = $this->categories->findIncludingDeletedById($id);
        return $category !== null && $category['deleted_at'] !== null && $this->categories->delete($id);
    }

    public function restore(int $id): bool { return $this->categories->restore($id); }

    private function inputString(array $input, string $key): ?string
    {
        if (!array_key_exists($key, $input)) {
            return '';
        }

        return is_string($input[$key]) ? trim($input[$key]) : null;
    }
}

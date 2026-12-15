<?php

namespace app\services;

use app\models\BookModel;
use app\models\CategoryModel;

class BookService
{
    private BookModel $books;
    private ?CategoryModel $categories;
    private int $pageSize;

    public function __construct(BookModel $books, int $pageSize = 10, ?CategoryModel $categories = null)
    {
        $this->books = $books;
        $this->pageSize = max(1, min($pageSize, 50));
        $this->categories = $categories;
    }

    /** Prépare les livres, filtres, tri serveur et pagination. */
    public function listBooks(
        string $search = '',
        int $page = 1,
        ?int $categoryId = null,
        string $sort = 'title',
        string $dir = 'asc',
        ?int $stockMax = null
    ): array {
        $search = trim($search);
        $allowedSorts = ['title', 'author', 'category', 'price', 'stock'];
        $sort = in_array($sort, $allowedSorts, true) ? $sort : 'title';
        $dir = strtolower($dir) === 'desc' ? 'desc' : 'asc';
        $categoryId = ($categoryId !== null && $categoryId > 0) ? $categoryId : null;

        $total = $this->books->countInCatalogue($search, $categoryId, $stockMax);
        $totalPages = max(1, (int) ceil($total / $this->pageSize));
        $page = max(1, min($page, $totalPages));

        return [
            'items' => $this->books->catalogue($search, $categoryId, $sort, $dir, $this->pageSize, ($page - 1) * $this->pageSize, $stockMax),
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'pageSize' => $this->pageSize,
            'total' => $total,
            'totalPages' => $totalPages,
            'stockMax' => $stockMax,
        ];
    }

    /**
     * Valide et crée un livre.
     *
     * @return array{id: ?int, errors: array<string, string>, data: array<string, mixed>}
     */
    public function create(array $input): array
    {
        return $this->save($input, null);
    }

    /**
     * Valide et modifie un livre.
     *
     * @return array{id: ?int, errors: array<string, string>, data: array<string, mixed>}
     */
    public function update(int $id, array $input): array
    {
        return $this->save($input, $id);
    }

    /** Archive le livre sans effacer ses exemplaires ni son historique d'emprunts. */
    public function delete(int $id): bool
    {
        return $this->books->softDelete($id);
    }

    /** Purge uniquement une fiche déjà archivée; les clés étrangères protègent l'historique. */
    public function purge(int $id): bool
    {
        $book = $this->books->findIncludingDeletedById($id);
        return $book !== null && $book['deleted_at'] !== null && $this->books->delete($id);
    }

    public function restore(int $id): bool { return $this->books->restore($id); }

    private function save(array $input, ?int $id): array
    {
        $categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT);
        $titleValue = $this->inputString($input, 'title');
        $authorValue = $this->inputString($input, 'author');
        $isbnValue = $this->inputString($input, 'isbn');
        $publisherValue = $this->inputString($input, 'publisher');
        $publishedYearValue = $this->inputString($input, 'published_year');
        $priceValue = $this->inputString($input, 'price');
        $stockValue = $this->inputString($input, 'stock');
        $descriptionValue = $this->inputString($input, 'description');
        $title = $titleValue ?? '';
        $author = $authorValue ?? '';
        $isbn = $isbnValue ?? '';
        $publisher = $publisherValue ?? '';
        $publishedYearRaw = $publishedYearValue ?? '';
        $priceRaw = $priceValue ?? '';
        $stockRaw = $stockValue ?? '';
        $description = $descriptionValue ?? '';

        $errors = [];

        if ($categoryId === false || $categoryId <= 0) {
            $errors['category_id'] = 'Veuillez sélectionner une catégorie.';
        } elseif ($this->categories !== null && $this->categories->findById((int) $categoryId) === null) {
            $errors['category_id'] = 'La catégorie sélectionnée est introuvable.';
        }

        if ($titleValue === null) {
            $errors['title'] = 'Le titre doit être une valeur textuelle.';
        } elseif ($title === '') {
            $errors['title'] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($title) > 200) {
            $errors['title'] = 'Le titre ne doit pas dépasser 200 caractères.';
        }

        if ($authorValue === null) {
            $errors['author'] = 'L’auteur doit être une valeur textuelle.';
        } elseif ($author === '') {
            $errors['author'] = 'L’auteur est obligatoire.';
        } elseif (mb_strlen($author) > 150) {
            $errors['author'] = 'L’auteur ne doit pas dépasser 150 caractères.';
        }

        $normalizedIsbn = null;
        if ($isbnValue === null) {
            $errors['isbn'] = 'L’ISBN doit être une valeur textuelle.';
        } elseif ($isbn !== '') {
            $compactIsbn = str_replace(['-', ' '], '', $isbn);
            if (!preg_match('/^(?:\d{9}[\dX]|\d{13})$/i', $compactIsbn)) {
                $errors['isbn'] = 'L’ISBN doit contenir 10 ou 13 caractères valides.';
            } elseif (
                $this->books->findByIsbn($isbn, $id) !== null
                || $this->books->findByIsbn($compactIsbn, $id) !== null
            ) {
                $errors['isbn'] = 'Un livre avec cet ISBN existe déjà.';
            } else {
                $normalizedIsbn = $compactIsbn;
            }
        }

        if ($publisherValue === null) {
            $errors['publisher'] = 'L’éditeur doit être une valeur textuelle.';
        } elseif ($publisher !== '' && mb_strlen($publisher) > 150) {
            $errors['publisher'] = 'L’éditeur ne doit pas dépasser 150 caractères.';
        }

        $publishedYear = null;
        if ($publishedYearValue === null) {
            $errors['published_year'] = 'L’année de publication doit être une valeur numérique.';
        } elseif ($publishedYearRaw !== '') {
            $year = filter_var($publishedYearRaw, FILTER_VALIDATE_INT);
            if ($year === false || $year < 1000 || $year > 2100) {
                $errors['published_year'] = 'L’année de publication doit être comprise entre 1000 et 2100.';
            } else {
                $publishedYear = (int) $year;
            }
        }

        $price = 0.0;
        if ($priceValue === null || $priceRaw === '') {
            $errors['price'] = 'Le prix unitaire est obligatoire.';
        } else {
            $normalizedPrice = str_replace(',', '.', $priceRaw);
            if (!is_numeric($normalizedPrice) || (float) $normalizedPrice < 0) {
                $errors['price'] = 'Le prix unitaire doit être un nombre positif ou nul.';
            } else {
                $price = round((float) $normalizedPrice, 2);
            }
        }

        $stock = 0;
        if ($stockValue === null || $stockRaw === '') {
            $errors['stock'] = 'Le stock est obligatoire.';
        } else {
            $parsedStock = filter_var($stockRaw, FILTER_VALIDATE_INT);
            if ($parsedStock === false || $parsedStock < 0) {
                $errors['stock'] = 'Le stock doit être un entier positif ou nul.';
            } else {
                $stock = (int) $parsedStock;
            }
        }

        if ($descriptionValue === null) {
            $errors['description'] = 'La description doit être une valeur textuelle.';
        } elseif ($description !== '' && mb_strlen($description) > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
        }

        $data = [
            'category_id' => $categoryId !== false ? (int) $categoryId : null,
            'title' => $title,
            'author' => $author,
            'isbn' => $normalizedIsbn,
            'publisher' => $publisher === '' ? null : $publisher,
            'published_year' => $publishedYear,
            'price' => isset($errors['price']) ? $priceRaw : $price,
            'stock' => isset($errors['stock']) ? $stockRaw : $stock,
            'description' => $description === '' ? null : $description,
        ];

        if ($errors !== []) {
            return ['id' => null, 'errors' => $errors, 'data' => $data];
        }

        if ($id === null) {
            $id = $this->books->create($data);
        } else {
            $this->books->update($id, $data);
        }

        return ['id' => $id, 'errors' => [], 'data' => $data];
    }

    private function inputString(array $input, string $key): ?string
    {
        if (!array_key_exists($key, $input)) {
            return '';
        }

        return is_string($input[$key]) ? trim($input[$key]) : null;
    }
}

<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$data = $data ?? [];
$errors = $errors ?? [];
$selectedCategory = (string) ($data['category_id'] ?? '');
$activeCategoryIds = array_map(static function (array $category): string {
    return (string) $category['id'];
}, $categories);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier un livre — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'books'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main page-narrow">
    <?php $breadcrumbs = [['label' => 'Livres', 'url' => '/books'], ['label' => $book['title'], 'url' => '/livres/' . (int) $book['id']], ['label' => 'Modifier']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1>Modifier le livre</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form class="card" method="post" action="/livres/<?= (int) $book['id'] ?>">
        <input type="hidden" name="_csrf" value="<?= $e($csrf ?? \app\services\CsrfService::token()) ?>">
        <div class="field">
            <label for="title">Titre *</label>
            <input id="title" name="title" required maxlength="200" value="<?= $e($data['title'] ?? '') ?>" aria-describedby="title-error">
            <?php if (isset($errors['title'])): ?><small class="field-error" id="title-error"><?= $e($errors['title']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="author">Auteur *</label>
            <input id="author" name="author" required maxlength="150" value="<?= $e($data['author'] ?? '') ?>" aria-describedby="author-error">
            <?php if (isset($errors['author'])): ?><small class="field-error" id="author-error"><?= $e($errors['author']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="category_id">Catégorie *</label>
            <select id="category_id" name="category_id" required aria-describedby="category-error">
                <option value="">Choisir une catégorie</option>
                <?php if (!in_array($selectedCategory, $activeCategoryIds, true) && $selectedCategory !== ''): ?>
                    <option value="<?= $e($selectedCategory) ?>" selected>Catégorie archivée — choisissez une catégorie active</option>
                <?php endif; ?>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"<?= $selectedCategory === (string) $category['id'] ? ' selected' : '' ?>><?= $e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?><small class="field-error" id="category-error"><?= $e($errors['category_id']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="isbn">ISBN</label>
            <input id="isbn" name="isbn" maxlength="17" value="<?= $e($data['isbn'] ?? '') ?>" aria-describedby="isbn-error">
            <?php if (isset($errors['isbn'])): ?><small class="field-error" id="isbn-error"><?= $e($errors['isbn']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="publisher">Éditeur</label>
            <input id="publisher" name="publisher" maxlength="150" value="<?= $e($data['publisher'] ?? '') ?>" aria-describedby="publisher-error">
            <?php if (isset($errors['publisher'])): ?><small class="field-error" id="publisher-error"><?= $e($errors['publisher']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="published_year">Année de publication</label>
            <input id="published_year" name="published_year" type="number" min="1000" max="2100" value="<?= $e($data['published_year'] ?? '') ?>" aria-describedby="year-error">
            <?php if (isset($errors['published_year'])): ?><small class="field-error" id="year-error"><?= $e($errors['published_year']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="price">Prix unitaire (Ar) *</label>
            <input id="price" name="price" type="number" step="0.01" min="0" required value="<?= $e($data['price'] ?? '0') ?>" aria-describedby="price-error">
            <?php if (isset($errors['price'])): ?><small class="field-error" id="price-error"><?= $e($errors['price']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="stock">Stock *</label>
            <input id="stock" name="stock" type="number" min="0" required value="<?= $e($data['stock'] ?? '0') ?>" aria-describedby="stock-error">
            <?php if (isset($errors['stock'])): ?><small class="field-error" id="stock-error"><?= $e($errors['stock']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="2000" aria-describedby="description-error"><?= $e($data['description'] ?? '') ?></textarea>
            <?php if (isset($errors['description'])): ?><small class="field-error" id="description-error"><?= $e($errors['description']) ?></small><?php endif; ?>
        </div>
        <div class="actions-row">
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            <a class="btn btn-secondary" href="/livres/<?= (int) $book['id'] ?>">Annuler</a>
        </div>
    </form>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

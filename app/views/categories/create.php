<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$data = $data ?? [];
$errors = $errors ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer une catégorie — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'categories-create'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main page-narrow">
    <?php $breadcrumbs = [['label' => 'Catégories', 'url' => '/categories'], ['label' => 'Créer une catégorie']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1>Créer une catégorie</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form class="card" method="post" action="/categories">
        <input type="hidden" name="_csrf" value="<?= $e($csrf ?? \app\services\CsrfService::token()) ?>">
        <div class="field">
            <label for="name">Nom *</label>
            <input id="name" name="name" required maxlength="100" value="<?= $e($data['name'] ?? '') ?>" aria-describedby="name-error">
            <?php if (isset($errors['name'])): ?><small class="field-error" id="name-error"><?= $e($errors['name']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="1000" aria-describedby="description-error"><?= $e($data['description'] ?? '') ?></textarea>
            <?php if (isset($errors['description'])): ?><small class="field-error" id="description-error"><?= $e($errors['description']) ?></small><?php endif; ?>
        </div>
        <div class="actions-row">
            <button type="submit" class="btn btn-primary">Enregistrer la catégorie</button>
            <a class="btn btn-secondary" href="/categories">Annuler</a>
        </div>
    </form>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

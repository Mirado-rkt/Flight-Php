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
    <title>Créer une catégorie — Bibliothèque</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:700px;margin:2rem auto;padding:0 1rem}a{color:#075985}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem}.field{margin:1rem 0}label{display:block;font-weight:600;margin-bottom:.3rem}input,textarea,button{box-sizing:border-box;font:inherit;width:100%;padding:.65rem;border:1px solid #aebdc6;border-radius:6px}textarea{min-height:110px}button{width:auto;background:#075985;color:white;border:0;cursor:pointer;margin-top:.5rem}.error{color:#a11616}.success{padding:.75rem;background:#e6f4ec;color:#215c38;border-radius:6px}.links{display:flex;gap:1rem;flex-wrap:wrap;margin:1rem 0}
    </style>
</head>
<body>
<main>
    <nav class="links" aria-label="Navigation">
        <a href="/books">Catalogue</a><a href="/categories">Catégories</a><a href="/livres/nouveau">Créer un livre</a><a href="/commandes">Commandes</a>
    </nav>
    <h1>Créer une catégorie</h1>
    <?php if ($success): ?><p class="success" role="status"><?= $e($success) ?></p><?php endif; ?>
    <form class="card" method="post" action="/categories">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="name">Nom *</label>
            <input id="name" name="name" required maxlength="100" value="<?= $e($data['name'] ?? '') ?>" aria-describedby="name-error">
            <?php if (isset($errors['name'])): ?><small class="error" id="name-error"><?= $e($errors['name']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="1000" aria-describedby="description-error"><?= $e($data['description'] ?? '') ?></textarea>
            <?php if (isset($errors['description'])): ?><small class="error" id="description-error"><?= $e($errors['description']) ?></small><?php endif; ?>
        </div>
        <button type="submit">Enregistrer la catégorie</button>
    </form>
</main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$canManage = in_array($_SESSION['user']['role'] ?? '', ['gestionnaire', 'administrateur'], true);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Catégories — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'categories'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <div class="page-header">
        <div>
            <h1>Catégories</h1>
            <p class="page-subtitle">Classement des ouvrages du catalogue.</p>
        </div>
        <?php if ($canManage): ?>
            <div class="actions-row" style="margin:0;">
                <a class="btn btn-primary" href="/categories/nouvelle">+ Nouvelle catégorie</a>
            </div>
        <?php endif; ?>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <?php if ($categories === []): ?>
        <div class="empty-state">
            <p>Aucune catégorie enregistrée.<?php if ($canManage): ?> <a href="/categories/nouvelle">Créer la première catégorie</a>.<?php endif; ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table table-responsive">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Description</th>
                        <th scope="col">Livres</th>
                        <?php if ($canManage): ?><th scope="col">Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td data-label="Nom"><strong><?= $e($category['name']) ?></strong></td>
                            <td data-label="Description"><?= $e($category['description'] ?: '—') ?></td>
                            <td data-label="Livres" class="num"><?= (int) $category['book_count'] ?></td>
                            <?php if ($canManage): ?>
                                <td data-label="Actions">
                                    <form method="post" action="/categories/<?= (int) $category['id'] ?>/supprimer" onsubmit="return confirm('Archiver cette catégorie ?')">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf ?? \app\services\CsrfService::token()) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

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
    <title>Catégories — Librairie</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; color: #192b3a; background: #f3f6f8; }
        body { margin: 0; }
        header { background: #153b50; color: white; padding: 1rem max(1rem, calc((100% - 1100px) / 2)); }
        header a { color: white; margin-right: 1rem; text-decoration: none; }
        main { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        .table-wrap { overflow-x: auto; background: white; border: 1px solid #dce4e9; border-radius: .65rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: .85rem 1rem; border-bottom: 1px solid #e7edf0; }
        th { background: #edf3f6; }
        .success { padding: .75rem; background: #e6f4ec; color: #215c38; border-radius: 6px; }
    </style>
</head>
<body>
<?php $activeNav = 'categories'; require __DIR__ . '/../partials/navbar.php'; ?>
<main>
    <h1>Catégories</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?php if ($categories === []): ?>
        <p>Aucune catégorie enregistrée.<?php if ($canManage): ?> <a href="/categories/nouvelle">Créer la première catégorie</a>.<?php endif; ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nom</th><th>Description</th><th>Livres</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?= $e($category['name']) ?></td>
                            <td><?= $e($category['description'] ?: '—') ?></td>
                            <td><?= (int) $category['book_count'] ?></td>
                            <?php if ($canManage): ?><td><form method="post" action="/categories/<?= (int) $category['id'] ?>/supprimer" onsubmit="return confirm('Archiver cette catégorie ? Les livres associés seront conservés.')"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button type="submit">Archiver</button></form></td><?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

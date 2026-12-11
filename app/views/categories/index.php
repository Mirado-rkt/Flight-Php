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
<header>
    <nav aria-label="Navigation principale">
        <a href="/books">Livres</a>
        <a href="/categories" aria-current="page">Catégories</a>
        <a href="/commandes">Commandes</a>
        <a href="/mon-profil">Mon profil</a>
        <?php if (!$canManage): ?><a href="/commandes/nouvelle">+ Commander</a><?php endif; ?>
        <?php if ($canManage): ?>
            <a href="/members">Clients</a>
            <a href="/categories/nouvelle">+ Catégorie</a>
            <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?><a href="/corbeille">Corbeille</a><?php endif; ?>
            <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?><a href="/tableau-de-bord">Tableau de bord</a><?php endif; ?>
        <?php endif; ?>
    </nav>
</header>
<main>
    <h1>Catégories</h1>
    <?php if (!empty($success)): ?><p class="success" role="status"><?= $e($success) ?></p><?php endif; ?>
    <?php if ($categories === []): ?>
        <p>Aucune catégorie enregistrée.</p>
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

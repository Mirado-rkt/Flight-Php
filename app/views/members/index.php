<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$pageUrl = static function (int $targetPage) use ($search): string {
    return '/members?' . http_build_query(['q' => $search, 'page' => $targetPage]);
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Adhérents — Bibliothèque</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; color: #192b3a; background: #f3f6f8; }
        body { margin: 0; }
        header { background: #153b50; color: white; padding: 1rem max(1rem, calc((100% - 1100px) / 2)); }
        header a { color: white; margin-right: 1rem; text-decoration: none; }
        main { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        h1 { margin-bottom: .4rem; }
        .toolbar, .pagination { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin: 1.25rem 0; }
        form { display: flex; gap: .5rem; }
        input, button, .pagination a { font: inherit; padding: .65rem .8rem; border: 1px solid #b7c7d1; border-radius: .45rem; }
        button, .pagination a { background: white; color: #153b50; cursor: pointer; text-decoration: none; }
        .table-wrap { overflow-x: auto; background: white; border: 1px solid #dce4e9; border-radius: .65rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: .85rem 1rem; border-bottom: 1px solid #e7edf0; }
        th { background: #edf3f6; }
        .empty { background: white; border-radius: .65rem; padding: 1.5rem; }
        .muted { color: #536977; }
        .status { display: inline-block; padding: .2rem .55rem; border-radius: 1rem; background: #e6f4ec; color: #215c38; }
        .status.inactive { background: #fceaea; color: #842d2d; }
        @media (max-width: 600px) { main { margin-top: 1rem; } th, td { padding: .65rem; } }
    </style>
</head>
<body>
<header>
    <nav aria-label="Navigation principale">
        <a href="/books">Livres</a>
        <a href="/members" aria-current="page">Adhérents</a>
        <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?><a href="/utilisateurs">Utilisateurs</a><?php endif; ?>
        <span><?= $escape($_SESSION['user']['full_name'] ?? '') ?> (<?= $escape($_SESSION['user']['role'] ?? '') ?>)</span>
        <form method="post" action="/deconnexion" style="display:inline-flex"><input type="hidden" name="_csrf" value="<?= $escape(\app\services\CsrfService::token()) ?>"><button type="submit">Déconnexion</button></form>
        <a href="/livres/nouveau">Créer un livre</a>
        <a href="/categories/nouvelle">Créer une catégorie</a>
        <a href="/emprunts/nouveau">Créer un emprunt</a>
    </nav>
</header>
<main>
    <h1>Adhérents</h1>
    <?php if (!empty($success)): ?><p role="status"><?= $escape($success) ?></p><?php endif; ?>
    <p class="muted">Liste des personnes inscrites à la bibliothèque.</p>

    <div class="toolbar">
        <form method="get" action="/members" role="search">
            <label for="q">Rechercher</label>
            <input id="q" name="q" type="search" value="<?= $escape($search) ?>" placeholder="Nom, e-mail ou téléphone">
            <button type="submit">Chercher</button>
        </form>
        <span class="muted"><?= (int) $total ?> adhérent(s)</span>
        <a href="/adherents/nouveau">Créer un adhérent</a>
    </div>

    <?php if ($items === []): ?>
        <p class="empty">Aucun adhérent ne correspond à cette recherche.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col">Téléphone</th><th scope="col">Inscription</th><th scope="col">Statut</th><th scope="col">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $member): ?>
                        <tr>
                            <td><a href="/adherents/<?= (int) $member['id'] ?>"><?= $escape($member['first_name'] . ' ' . $member['last_name']) ?></a></td>
                            <td><?= $escape($member['email'] ?: '—') ?></td>
                            <td><?= $escape($member['phone'] ?: '—') ?></td>
                            <td><?= $escape($member['registered_on']) ?></td>
                            <td><span class="status<?= (int) $member['is_active'] === 1 ? '' : ' inactive' ?>"><?= (int) $member['is_active'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                            <td><a href="/adherents/<?= (int) $member['id'] ?>/modifier">Modifier</a>
                                <form method="post" action="/adherents/<?= (int) $member['id'] ?>/supprimer" onsubmit="return confirm('Archiver cet adhérent ? Son historique d’emprunts sera conservé.')">
                                    <input type="hidden" name="_csrf" value="<?= $escape(\app\services\CsrfService::token()) ?>">
                                    <button type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <nav class="pagination" aria-label="Pagination des adhérents">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
        <span>
            <?php if ($page > 1): ?><a href="<?= $escape($pageUrl($page - 1)) ?>">Précédent</a><?php endif; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $escape($pageUrl($page + 1)) ?>">Suivant</a><?php endif; ?>
        </span>
    </nav>
</main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

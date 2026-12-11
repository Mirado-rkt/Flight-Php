<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$buildUrl = static function (array $overrides = []) use ($search, $statusFilter, $sort, $dir, $page): string {
    $params = array_merge([
        'q' => $search,
        'status' => $statusFilter === null ? '' : (string) $statusFilter,
        'sort' => $sort,
        'dir' => $dir,
        'page' => $page,
    ], $overrides);
    $params = array_filter($params, static function ($v): bool {
        return $v !== '' && $v !== null;
    });
    return '/members?' . http_build_query($params);
};
$sortLink = static function (string $col, string $label) use ($sort, $dir, $buildUrl, $escape): string {
    $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $col ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
    return '<a href="' . $escape($buildUrl(['sort' => $col, 'dir' => $nextDir, 'page' => 1])) . '">' . $escape($label . $arrow) . '</a>';
};
$hasFilters = $search !== '' || $statusFilter !== null;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clients — Librairie</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; color: #192b3a; background: #f3f6f8; }
        body { margin: 0; }
        header { background: #153b50; color: white; padding: 1rem max(1rem, calc((100% - 1100px) / 2)); }
        header a { color: white; margin-right: 1rem; text-decoration: none; }
        main { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        h1 { margin-bottom: .4rem; }
        .toolbar, .pagination { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin: 1.25rem 0; }
        form.filter-form { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
        input, select, button, .pagination a, .reset-link { font: inherit; padding: .55rem .75rem; border: 1px solid #b7c7d1; border-radius: .45rem; }
        button, .pagination a, .reset-link { background: white; color: #153b50; cursor: pointer; text-decoration: none; }
        .table-wrap { overflow-x: auto; background: white; border: 1px solid #dce4e9; border-radius: .65rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: .85rem 1rem; border-bottom: 1px solid #e7edf0; }
        th { background: #edf3f6; }
        th a { color: inherit; text-decoration: none; }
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
        <a href="/categories">Catégories</a>
        <a href="/commandes">Commandes</a>
        <a href="/members" aria-current="page">Clients</a>
        <a href="/livres/nouveau">+ Livre</a>
        <a href="/categories/nouvelle">+ Catégorie</a>
    </nav>
</header>
<main>
    <h1>Clients</h1>
    <?php if (!empty($success)): ?><p role="status"><?= $escape($success) ?></p><?php endif; ?>
    <p class="muted">Liste des clients enregistrés.</p>

    <div class="toolbar">
        <form id="members-filter-form" class="filter-form" method="get" action="/members" role="search">
            <input type="hidden" name="sort" value="<?= $escape($sort) ?>">
            <input type="hidden" name="dir" value="<?= $escape($dir) ?>">
            <label for="q">Rechercher</label>
            <input id="q" name="q" type="search" value="<?= $escape($search) ?>" placeholder="Nom, e-mail ou téléphone">
            <label for="status">Statut</label>
            <select id="status" name="status">
                <option value="">Tous</option>
                <option value="1"<?= $statusFilter === 1 ? ' selected' : '' ?>>Actif</option>
                <option value="0"<?= $statusFilter === 0 ? ' selected' : '' ?>>Inactif</option>
            </select>
            <button type="submit">Chercher</button>
            <?php if ($hasFilters): ?><a class="reset-link" href="/members">Réinitialiser</a><?php endif; ?>
        </form>
        <span class="muted"><?= (int) $total ?> client(s)</span>
        <a href="/adherents/nouveau">Créer un client</a>
    </div>

    <?php if ($items === []): ?>
        <p class="empty">Aucun client ne correspond à votre recherche ou au filtre sélectionné.<?php if ($hasFilters): ?> <a href="/members">Réinitialiser les filtres</a>.<?php endif; ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col"><?= $sortLink('last_name', 'Nom') ?></th>
                        <th scope="col"><?= $sortLink('email', 'E-mail') ?></th>
                        <th scope="col">Téléphone</th>
                        <th scope="col"><?= $sortLink('registered_on', 'Inscription') ?></th>
                        <th scope="col"><?= $sortLink('is_active', 'Statut') ?></th>
                        <th scope="col">Actions</th>
                    </tr>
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
                                <form method="post" action="/adherents/<?= (int) $member['id'] ?>/supprimer" style="display:inline-flex" onsubmit="return confirm('Archiver ce client ? Son historique de commandes sera conservé.')">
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

    <nav class="pagination" aria-label="Pagination des clients">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
        <span>
            <?php if ($page > 1): ?><a href="<?= $escape($buildUrl(['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $escape($buildUrl(['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
        </span>
    </nav>
</main>
<script>
(function () {
    var form = document.getElementById('members-filter-form');
    var input = document.getElementById('q');
    var status = document.getElementById('status');
    var timer = null;
    if (!form || !input) return;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { form.submit(); }, 350);
    });
    if (status) {
        status.addEventListener('change', function () { form.submit(); });
    }
})();
</script>
</body>
</html>

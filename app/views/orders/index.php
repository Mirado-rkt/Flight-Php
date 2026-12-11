<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$isStaff = in_array($user['role'] ?? '', ['gestionnaire', 'administrateur'], true);
$statusLabels = [
    'envoyee' => 'Envoyée',
    'traitee' => 'Traitée',
    'annulee' => 'Annulée',
];
$buildUrl = static function (array $overrides = []) use ($filters, $sort, $dir, $page): string {
    $params = array_merge([
        'q' => $filters['q'],
        'status' => $filters['status'],
        'date_from' => $filters['date_from'],
        'date_to' => $filters['date_to'],
        'sort' => $sort,
        'dir' => $dir,
        'page' => $page,
    ], $overrides);
    $params = array_filter($params, static function ($v): bool {
        return $v !== '' && $v !== null;
    });
    return '/commandes?' . http_build_query($params);
};
$sortLink = static function (string $col, string $label) use ($sort, $dir, $buildUrl, $e): string {
    $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $col ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
    return '<a href="' . $e($buildUrl(['sort' => $col, 'dir' => $nextDir, 'page' => 1])) . '">' . $e($label . $arrow) . '</a>';
};
$hasFilters = $filters['q'] !== '' || $filters['status'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Commandes — Librairie</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; color: #192b3a; background: #f3f6f8; }
        body { margin: 0; }
        header { background: #153b50; color: white; padding: 1rem max(1rem, calc((100% - 1100px) / 2)); }
        header a { color: white; margin-right: 1rem; text-decoration: none; }
        main { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        .toolbar, .pagination { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin: 1.25rem 0; }
        form.filter-form { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
        input, select, button, .pagination a, .reset-link { font: inherit; padding: .5rem .7rem; border: 1px solid #b7c7d1; border-radius: .45rem; }
        button, .pagination a, .reset-link { background: white; color: #153b50; cursor: pointer; text-decoration: none; }
        .table-wrap { overflow-x: auto; background: white; border: 1px solid #dce4e9; border-radius: .65rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: .85rem 1rem; border-bottom: 1px solid #e7edf0; }
        th { background: #edf3f6; }
        th a { color: inherit; text-decoration: none; }
        .badge { display: inline-block; padding: .2rem .6rem; border-radius: 99px; background: #e0f2fe; font-size: .85rem; }
        .badge.annulee { background: #fee2e2; color: #842d2d; }
        .badge.traitee { background: #e6f4ec; color: #215c38; }
        .empty { background: white; border-radius: .65rem; padding: 1.5rem; }
        .muted { color: #536977; }
        .success { padding: .75rem; background: #e6f4ec; color: #215c38; border-radius: 6px; }
        .error { padding: .75rem; background: #fee2e2; color: #842d2d; border-radius: 6px; }
    </style>
</head>
<body>
<header>
    <nav aria-label="Navigation principale">
        <a href="/books">Livres</a>
        <a href="/categories">Catégories</a>
        <a href="/commandes" aria-current="page">Commandes</a>
        <a href="/mon-profil">Mon profil</a>
        <?php if (!$isStaff): ?><a href="/commandes/nouvelle">+ Nouvelle commande</a><?php endif; ?>
        <?php if ($isStaff): ?><a href="/members">Clients</a><?php endif; ?>
        <?php if (($user['role'] ?? '') === 'administrateur'): ?><a href="/corbeille">Corbeille</a><?php endif; ?>
        <?php if (($user['role'] ?? '') === 'administrateur'): ?><a href="/tableau-de-bord">Tableau de bord</a><?php endif; ?>
        <span><?= $e($user['full_name'] ?? '') ?> (<?= $e($user['role'] ?? '') ?>)</span>
    </nav>
</header>
<main>
    <h1><?= $isStaff ? 'Toutes les commandes' : 'Mes commandes' ?></h1>
    <?php if (!empty($success)): ?><p class="success" role="status"><?= $e($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <div class="toolbar">
        <form id="orders-filter-form" class="filter-form" method="get" action="/commandes" role="search">
            <input type="hidden" name="sort" value="<?= $e($sort) ?>">
            <input type="hidden" name="dir" value="<?= $e($dir) ?>">
            <label for="q">Rechercher</label>
            <input id="q" name="q" type="search" value="<?= $e($filters['q']) ?>" placeholder="#, client, utilisateur">
            <label for="status">Statut</label>
            <select id="status" name="status">
                <option value="">Tous</option>
                <?php foreach ($statusLabels as $key => $label): ?>
                    <option value="<?= $e($key) ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="date_from">Du</label>
            <input id="date_from" name="date_from" type="date" value="<?= $e($filters['date_from']) ?>">
            <label for="date_to">Au</label>
            <input id="date_to" name="date_to" type="date" value="<?= $e($filters['date_to']) ?>">
            <button type="submit">Chercher</button>
            <?php if ($hasFilters): ?><a class="reset-link" href="/commandes">Réinitialiser</a><?php endif; ?>
        </form>
        <span class="muted"><?= (int) $total ?> commande(s)</span>
    </div>

    <?php if ($orders === []): ?>
        <p class="empty">Aucune commande ne correspond à votre recherche ou aux filtres sélectionnés.<?php if ($hasFilters): ?> <a href="/commandes">Réinitialiser les filtres</a>.<?php elseif (!$isStaff): ?> <a href="/commandes/nouvelle">Passer une commande</a>.<?php endif; ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= $sortLink('id', '#') ?></th>
                        <th><?= $sortLink('ordered_at', 'Date') ?></th>
                        <th><?= $sortLink('client', 'Client') ?></th>
                        <th>Utilisateur</th>
                        <th>Lignes</th>
                        <th><?= $sortLink('total_amount', 'Total') ?></th>
                        <th><?= $sortLink('status', 'Statut') ?></th>
                        <th>Détail</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= $e(date('d/m/Y', strtotime($order['ordered_at']))) ?></td>
                            <td><?= $e($order['first_name'] . ' ' . $order['last_name']) ?></td>
                            <td><?= $e($order['user_name']) ?></td>
                            <td><?= (int) $order['line_count'] ?></td>
                            <td><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                            <td><span class="badge <?= $e($order['status']) ?>"><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                            <td><a href="/commandes/<?= (int) $order['id'] ?>">Ouvrir</a></td>
                            <td><form method="post" action="/commandes/<?= (int) $order['id'] ?>/archiver" onsubmit="return confirm('Archiver cette commande ? Son historique sera conservé.')"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button type="submit">Archiver</button></form></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <nav class="pagination" aria-label="Pagination des commandes">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
        <span>
            <?php if ($page > 1): ?><a href="<?= $e($buildUrl(['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $e($buildUrl(['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
        </span>
    </nav>
</main>
<script>
(function () {
    var form = document.getElementById('orders-filter-form');
    var input = document.getElementById('q');
    var timer = null;
    if (!form || !input) return;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { form.submit(); }, 350);
    });
    ['status', 'date_from', 'date_to'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('change', function () { form.submit(); });
    });
})();
</script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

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
    <title>Commandes — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'orders'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <div class="page-header">
        <div>
            <h1><?= $isStaff ? 'Toutes les commandes' : 'Mes commandes' ?></h1>
            <p class="page-subtitle"><?= $isStaff ? 'Suivi, validation et annulation des commandes clients.' : 'Consultez et ajustez vos commandes en attente.' ?></p>
        </div>
        <?php if (!$isStaff): ?>
            <div class="actions-row" style="margin:0;">
                <a class="btn btn-primary" href="/commandes/nouvelle">+ Nouvelle commande</a>
            </div>
        <?php endif; ?>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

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
            <button type="submit" class="btn btn-secondary btn-sm">Chercher</button>
            <?php if ($hasFilters): ?><a class="btn btn-secondary btn-sm" href="/commandes">Réinitialiser</a><?php endif; ?>
        </form>
        <span class="muted"><strong class="num"><?= (int) $total ?></strong> commande(s)</span>
    </div>

    <?php if ($orders === []): ?>
        <div class="empty-state">
            <p>Aucune commande ne correspond à votre recherche ou aux filtres sélectionnés.</p>
            <?php if ($hasFilters): ?>
                <a class="btn btn-secondary btn-sm" href="/commandes">Réinitialiser les filtres</a>
            <?php elseif (!$isStaff): ?>
                <a class="btn btn-primary btn-sm" href="/commandes/nouvelle">Passer une commande</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table table-responsive">
                <thead>
                    <tr>
                        <th><?= $sortLink('id', '#') ?></th>
                        <th><?= $sortLink('ordered_at', 'Date') ?></th>
                        <th><?= $sortLink('client', 'Client') ?></th>
                        <th>Utilisateur</th>
                        <th>Lignes</th>
                        <th><?= $sortLink('total_amount', 'Total') ?></th>
                        <th><?= $sortLink('status', 'Statut') ?></th>
                        <th>Détail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td data-label="#" class="num"><strong>#<?= (int) $order['id'] ?></strong></td>
                            <td data-label="Date"><?= $e(date('d/m/Y', strtotime($order['ordered_at']))) ?></td>
                            <td data-label="Client"><?= $e($order['first_name'] . ' ' . $order['last_name']) ?></td>
                            <td data-label="Utilisateur"><?= $e($order['user_name']) ?></td>
                            <td data-label="Lignes" class="num"><?= (int) $order['line_count'] ?></td>
                            <td data-label="Total" class="num"><strong><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</strong></td>
                            <td data-label="Statut"><span class="badge <?= $e($order['status']) ?>"><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                            <td data-label="Détail"><a class="btn btn-secondary btn-sm" href="/commandes/<?= (int) $order['id'] ?>">Ouvrir</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <nav class="pagination" aria-label="Pagination des commandes">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
        <div class="pagination-links">
            <?php if ($page > 1): ?><a href="<?= $e($buildUrl(['page' => $page - 1])) ?>">← Précédent</a><?php endif; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $e($buildUrl(['page' => $page + 1])) ?>">Suivant →</a><?php endif; ?>
        </div>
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
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

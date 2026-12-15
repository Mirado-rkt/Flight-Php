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
    <title>Clients — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'members'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <div class="page-header">
        <div>
            <h1>Clients</h1>
            <p class="page-subtitle">Liste des clients enregistrés.</p>
        </div>
        <div class="actions-row" style="margin:0;">
            <a class="btn btn-primary" href="/adherents/nouveau">+ Créer un client</a>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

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
            <button type="submit" class="btn btn-secondary btn-sm">Chercher</button>
            <?php if ($hasFilters): ?><a class="btn btn-secondary btn-sm" href="/members">Réinitialiser</a><?php endif; ?>
        </form>
        <span class="muted"><strong class="num"><?= (int) $total ?></strong> client(s)</span>
    </div>

    <?php if ($items === []): ?>
        <div class="empty-state">
            <p>Aucun client ne correspond à votre recherche ou au filtre sélectionné.</p>
            <?php if ($hasFilters): ?><a class="btn btn-secondary btn-sm" href="/members">Réinitialiser les filtres</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table table-responsive">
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
                            <td data-label="Nom"><a href="/adherents/<?= (int) $member['id'] ?>"><strong><?= $escape($member['first_name'] . ' ' . $member['last_name']) ?></strong></a></td>
                            <td data-label="E-mail"><?= $escape($member['email'] ?: '—') ?></td>
                            <td data-label="Téléphone" class="num"><?= $escape($member['phone'] ?: '—') ?></td>
                            <td data-label="Inscription" class="num"><?= $escape($member['registered_on']) ?></td>
                            <td data-label="Statut"><span class="badge <?= (int) $member['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $member['is_active'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                            <td data-label="Actions">
                                <div class="table-actions">
                                    <a class="btn btn-secondary btn-sm" href="/adherents/<?= (int) $member['id'] ?>/modifier">Modifier</a>
                                    <form method="post" action="/adherents/<?= (int) $member['id'] ?>/supprimer" onsubmit="return confirm('Archiver ce client ? Son historique de commandes sera conservé.')">
                                        <input type="hidden" name="_csrf" value="<?= $escape(\app\services\CsrfService::token()) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <nav class="pagination" aria-label="Pagination des clients">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
        <div class="pagination-links">
            <?php if ($page > 1): ?><a href="<?= $escape($buildUrl(['page' => $page - 1])) ?>">← Précédent</a><?php endif; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $escape($buildUrl(['page' => $page + 1])) ?>">Suivant →</a><?php endif; ?>
        </div>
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
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

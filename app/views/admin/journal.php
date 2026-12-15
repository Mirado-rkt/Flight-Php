<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$buildUrl = static function (array $overrides = []) use ($filters, $page): string {
    $params = array_merge([
        'action' => $filters['action'],
        'user_id' => $filters['user_id'] ? (string) $filters['user_id'] : '',
        'date_from' => $filters['date_from'],
        'date_to' => $filters['date_to'],
        'page' => $page,
    ], $overrides);
    $params = array_filter($params, static function ($v): bool {
        return $v !== '' && $v !== null;
    });
    return '/admin/journal' . ($params !== [] ? '?' . http_build_query($params) : '');
};
$hasFilters = $filters['action'] !== '' || $filters['user_id'] !== null || $filters['date_from'] !== '' || $filters['date_to'] !== '';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Journal des actions sensibles — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'audit'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <div class="page-header">
        <div>
            <h1>Journal des actions sensibles</h1>
            <p class="page-subtitle">Historique des connexions échouées, suppressions et changements de rôle (aucune donnée sensible enregistrée).</p>
        </div>
    </div>

    <div class="toolbar">
        <form class="filter-form" method="get" action="/admin/journal" role="search">
            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="">Toutes</option>
                <?php foreach ($actions as $key => $label): ?>
                    <option value="<?= $e($key) ?>"<?= $filters['action'] === $key ? ' selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="user_id">Utilisateur</label>
            <select id="user_id" name="user_id">
                <option value="">Tous</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int) $u['id'] ?>"<?= (string) ($filters['user_id'] ?? '') === (string) $u['id'] ? ' selected' : '' ?>><?= $e($u['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="date_from">Du</label>
            <input id="date_from" name="date_from" type="date" value="<?= $e($filters['date_from']) ?>">
            <label for="date_to">Au</label>
            <input id="date_to" name="date_to" type="date" value="<?= $e($filters['date_to']) ?>">
            <button type="submit" class="btn btn-secondary btn-sm">Filtrer</button>
            <?php if ($hasFilters): ?><a class="btn btn-secondary btn-sm" href="/admin/journal">Réinitialiser</a><?php endif; ?>
        </form>
        <span class="muted"><strong class="num"><?= (int) $total ?></strong> entrée(s)</span>
    </div>

    <?php if ($logs === []): ?>
        <div class="empty-state">
            <p>Aucune action sensible enregistrée pour les critères sélectionnés.</p>
            <?php if ($hasFilters): ?><a class="btn btn-secondary btn-sm" href="/admin/journal">Réinitialiser les filtres</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table table-responsive">
                <thead>
                    <tr>
                        <th>Date / Heure</th>
                        <th>Action</th>
                        <th>Acteur</th>
                        <th>Cible</th>
                        <th>Détails</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td data-label="Date" class="num"><?= $e($log['created_at']) ?></td>
                            <td data-label="Action">
                                <span class="badge <?= in_array($log['action'], ['hard_delete', 'login_failed'], true) ? 'badge-danger' : 'badge-info' ?>">
                                    <?= $e($actions[$log['action']] ?? $log['action']) ?>
                                </span>
                            </td>
                            <td data-label="Acteur"><?= $e($log['user_name'] ?: ($log['actor_email'] ?: 'Anonyme')) ?></td>
                            <td data-label="Cible" class="num"><?= $log['entity_type'] ? $e($log['entity_type'] . ($log['entity_id'] ? ' #' . $log['entity_id'] : '')) : '—' ?></td>
                            <td data-label="Détails"><?= $e($log['details'] ?: '—') ?></td>
                            <td data-label="IP" class="num"><?= $e($log['ip_address'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <nav class="pagination" aria-label="Pagination du journal">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
        <div class="pagination-links">
            <?php if ($page > 1): ?><a href="<?= $e($buildUrl(['page' => $page - 1])) ?>">← Précédent</a><?php endif; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $e($buildUrl(['page' => $page + 1])) ?>">Suivant →</a><?php endif; ?>
        </div>
    </nav>
</main>
<script src="/js/nav.js" defer></script>
</body>
</html>

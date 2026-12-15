<?php
$e = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); };
$sections = [
    'books' => ['Livres', $books, static function (array $row): string { return $row['title']; }],
    'categories' => ['Catégories', $categories, static function (array $row): string { return $row['name']; }],
    'members' => ['Clients', $members, static function (array $row): string { return $row['first_name'] . ' ' . $row['last_name']; }],
    'orders' => ['Commandes', $orders, static function (array $row): string { return 'Commande #' . $row['id']; }],
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Corbeille — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'trash'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <div class="page-header">
        <div>
            <h1>Corbeille</h1>
            <p class="page-subtitle">Seul l’administrateur peut supprimer définitivement une archive. Les références encore utilisées bloquent la purge.</p>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <?php foreach ($sections as $type => [$label, $rows, $nameOf]): ?>
        <section class="card">
            <h2><?= $e($label) ?></h2>
            <?php if ($rows === []): ?>
                <div class="empty-state"><p>Aucune archive.</p></div>
            <?php else: ?>
                <div class="table-wrap" style="border:0;">
                    <table class="data-table table-responsive">
                        <thead><tr><th>Élément</th><th>Archivé le</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td data-label="Élément"><strong><?= $e($nameOf($row)) ?></strong></td>
                                <td data-label="Archivé le" class="num"><?= $e($row['deleted_at']) ?></td>
                                <td data-label="Action">
                                    <form method="post" action="/corbeille/<?= $e($type) ?>/<?= (int) $row['id'] ?>/restaurer">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm">Restaurer</button>
                                    </form>
                                    <form method="post" action="/corbeille/<?= $e($type) ?>/<?= (int) $row['id'] ?>/purger" onsubmit="return confirm('Supprimer définitivement cet élément ? Cette action est irréversible.')">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer définitivement</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

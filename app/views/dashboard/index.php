<?php
$e = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); };
$money = static function (float $amount): string { return number_format($amount, 0, ',', ' ') . ' Ar'; };
$todayStr = $today ?? date('Y-m-d');
$weekAgoStr = date('Y-m-d', strtotime($todayStr . ' -6 days'));
$monthStartStr = date('Y-m-01', strtotime($todayStr));
$yearStartStr = date('Y-01-01', strtotime($todayStr));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'dashboard'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <div class="page-header">
        <div>
            <h1>Tableau de bord</h1>
            <p class="page-subtitle">Vue d’ensemble de l’activité, du chiffre d’affaires et des alertes de stock.</p>
        </div>
        <div class="actions-row" style="margin:0;">
            <a class="btn btn-primary btn-sm" href="/livres/nouveau">+ Livre</a>
            <a class="btn btn-secondary btn-sm" href="/categories/nouvelle">+ Catégorie</a>
            <a class="btn btn-secondary btn-sm" href="/adherents/nouveau">+ Client</a>
            <a class="btn btn-secondary btn-sm" href="/utilisateurs">Utilisateurs</a>
        </div>
    </div>

    <section class="card" aria-labelledby="dashboard-alerts-title">
        <h2 id="dashboard-alerts-title">Alertes</h2>
        <?php if ((int) $lowStockCount === 0 && (int) $overdueOrdersCount === 0): ?>
            <p role="status">✓ Aucune alerte de stock bas ni de commande en retard.</p>
        <?php else: ?>
            <ul>
                <?php if ((int) $lowStockCount > 0): ?><li>⚠ Stock bas : <?= (int) $lowStockCount ?> livre(s) à 5 unités ou moins. <a href="/books?stock_max=5">Voir les livres concernés</a></li><?php endif; ?>
                <?php if ((int) $overdueOrdersCount > 0): $overdueDate = date('Y-m-d', strtotime($todayStr . ' -7 days')); ?><li>⚠ Commandes en retard : <?= (int) $overdueOrdersCount ?> commande(s) envoyée(s) depuis au moins 7 jours. <a href="/commandes?status=envoyee&amp;date_from=1900-01-01&amp;date_to=<?= $e($overdueDate) ?>">Voir les commandes concernées</a></li><?php endif; ?>
            </ul>
        <?php endif; ?>
    </section>

    <div class="toolbar">
        <form class="filter-form" method="get" action="/tableau-de-bord">
            <label for="date_from">Période du</label>
            <input id="date_from" name="date_from" type="date" required value="<?= $e($dateFrom) ?>">
            <label for="date_to">au</label>
            <input id="date_to" name="date_to" type="date" required value="<?= $e($dateTo) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Afficher</button>
        </form>
        <div class="actions-row" style="margin:0;">
            <a class="btn btn-secondary btn-sm" href="/tableau-de-bord?date_from=<?= $e($todayStr) ?>&amp;date_to=<?= $e($todayStr) ?>">Aujourd’hui</a>
            <a class="btn btn-secondary btn-sm" href="/tableau-de-bord?date_from=<?= $e($weekAgoStr) ?>&amp;date_to=<?= $e($todayStr) ?>">7 jours</a>
            <a class="btn btn-secondary btn-sm" href="/tableau-de-bord?date_from=<?= $e($monthStartStr) ?>&amp;date_to=<?= $e($todayStr) ?>">Ce mois</a>
            <a class="btn btn-secondary btn-sm" href="/tableau-de-bord?date_from=<?= $e($yearStartStr) ?>&amp;date_to=<?= $e($todayStr) ?>">Cette année</a>
        </div>
    </div>

    <section class="metric-grid" aria-label="Indicateurs principaux">
        <article class="metric-card">
            <h2>Commandes du jour</h2>
            <p class="metric-value num"><?= (int) $todayOrders ?></p>
            <a href="/commandes?date_from=<?= $e($todayStr) ?>&amp;date_to=<?= $e($todayStr) ?>">Voir la liste du jour →</a>
        </article>
        <article class="metric-card">
            <h2>Chiffre d’affaires traité</h2>
            <p class="metric-value num"><?= $e($money((float) $revenue)) ?></p>
            <p class="muted" style="margin:0 0 .5rem;"><strong class="num"><?= (int) $processedOrders ?></strong> traitée(s) · Panier moyen : <strong class="num"><?= $e($money((float) $averageOrder)) ?></strong></p>
            <a href="/commandes?status=traitee&amp;date_from=<?= $e($dateFrom) ?>&amp;date_to=<?= $e($dateTo) ?>">Voir les commandes traitées →</a>
        </article>
        <article class="metric-card">
            <h2>Commandes en attente</h2>
            <p class="metric-value num"><?= (int) $pendingOrders ?></p>
            <p class="muted" style="margin:0 0 .5rem;">Annulées sur la période : <strong class="num"><?= (int) $cancelledOrders ?></strong></p>
            <a href="/commandes?status=envoyee&amp;date_from=<?= $e($dateFrom) ?>&amp;date_to=<?= $e($dateTo) ?>">Traiter les commandes →</a>
        </article>
        <article class="metric-card">
            <h2>Catalogue &amp; Comptes</h2>
            <p class="metric-value num"><?= (int) ($counts['books'] ?? 0) ?> <span style="font-size:1rem;font-weight:500;">livre(s)</span></p>
            <p class="muted" style="margin:0 0 .5rem;"><strong class="num"><?= (int) ($counts['categories'] ?? 0) ?></strong> catégorie(s) · <strong class="num"><?= (int) ($counts['members'] ?? 0) ?></strong> client(s) · <strong class="num"><?= (int) ($counts['users'] ?? 0) ?></strong> compte(s)</p>
            <a href="/books">Gérer le catalogue →</a>
        </article>
    </section>

    <section class="card" aria-labelledby="chart-title">
        <h2 id="chart-title">Chiffre d’affaires par jour</h2>
        <p class="muted">Somme des commandes traitées, du <?= $e(date('d/m/Y', strtotime($dateFrom))) ?> au <?= $e(date('d/m/Y', strtotime($dateTo))) ?>.</p>
        <?php if ($chart === []): ?>
            <div class="empty-state"><p>Aucune commande traitée sur cette période.</p></div>
        <?php else: ?>
            <?php foreach ($chart as $point): $amount = (float) $point['revenue']; $width = $chartMax > 0 ? max(1, (int) round($amount * 100 / $chartMax)) : 0; ?>
                <div class="bar-row">
                    <span><?= $e(date('d/m/Y', strtotime($point['day']))) ?> <small class="muted">(<?= (int) $point['order_count'] ?>)</small></span>
                    <div class="bar-track" role="img" aria-label="<?= $e($money($amount)) ?>"><div class="bar" style="width:<?= $width ?>%"></div></div>
                    <strong class="num"><?= $e($money($amount)) ?></strong>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <div class="detail-grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1rem;margin-top:1.25rem;">
        <section class="card" aria-labelledby="pending-title">
            <h2 id="pending-title">Commandes en attente de validation</h2>
            <?php if ($recentPending === []): ?>
                <div class="empty-state"><p>Aucune commande en attente pour le moment.</p></div>
            <?php else: ?>
                <div class="table-wrap" style="border:0;">
                    <table class="data-table table-responsive">
                        <thead><tr><th>#</th><th>Client</th><th>Date</th><th>Total</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentPending as $order): ?>
                            <tr>
                                <td data-label="#" class="num"><strong>#<?= (int) $order['id'] ?></strong></td>
                                <td data-label="Client"><?= $e($order['first_name'] . ' ' . $order['last_name']) ?></td>
                                <td data-label="Date"><?= $e(date('d/m/Y', strtotime($order['ordered_at']))) ?></td>
                                <td data-label="Total" class="num"><?= $e($money((float) $order['total_amount'])) ?></td>
                                <td data-label="Action"><a class="btn btn-primary btn-sm" href="/commandes/<?= (int) $order['id'] ?>">Traiter</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="card" aria-labelledby="top-books-title">
            <h2 id="top-books-title">Livres les plus commandés (période)</h2>
            <?php if ($topBooks === []): ?>
                <div class="empty-state"><p>Aucune vente traitée sur cette période.</p></div>
            <?php else: ?>
                <div class="table-wrap" style="border:0;">
                    <table class="data-table table-responsive">
                        <thead><tr><th>Livre</th><th>Qté</th><th>Chiffre d’affaires</th></tr></thead>
                        <tbody>
                        <?php foreach ($topBooks as $book): ?>
                            <tr>
                                <td data-label="Livre"><a href="/livres/<?= (int) $book['id'] ?>"><strong><?= $e($book['title']) ?></strong></a><br><small class="muted"><?= $e($book['author']) ?></small></td>
                                <td data-label="Qté" class="num"><strong><?= (int) $book['total_qty'] ?></strong></td>
                                <td data-label="CA" class="num"><?= $e($money((float) $book['total_sales'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <section class="card" aria-labelledby="stock-alert-title" style="margin-top:1.25rem;">
        <h2 id="stock-alert-title">Alertes de stock faible (≤ 5 unités)</h2>
        <?php if ($lowStockBooks === []): ?>
            <div class="empty-state"><p>Tous les livres ont un stock supérieur à 5 unités.</p></div>
        <?php else: ?>
            <div class="table-wrap" style="border:0;">
                <table class="data-table table-responsive">
                    <thead><tr><th>Livre</th><th>Catégorie</th><th>Stock</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($lowStockBooks as $book): ?>
                        <tr>
                            <td data-label="Livre"><a href="/livres/<?= (int) $book['id'] ?>"><strong><?= $e($book['title']) ?></strong></a> — <span class="muted"><?= $e($book['author']) ?></span></td>
                            <td data-label="Catégorie"><?= $e($book['category_name']) ?></td>
                            <td data-label="Stock">
                                <span class="badge <?= (int) $book['stock'] === 0 ? 'badge-danger' : 'badge-info' ?>">
                                    <?= (int) $book['stock'] === 0 ? 'Rupture (0)' : (int) $book['stock'] . ' unité(s)' ?>
                                </span>
                            </td>
                            <td data-label="Action"><a class="btn btn-secondary btn-sm" href="/livres/<?= (int) $book['id'] ?>/modifier">Réapprovisionner</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<script src="/js/nav.js" defer></script>
</body>
</html>

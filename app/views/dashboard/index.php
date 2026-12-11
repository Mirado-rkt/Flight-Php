<?php
$e = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); };
$money = static function (float $amount): string { return number_format($amount, 0, ',', ' ') . ' Ar'; };
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord — Administration</title>
    <style>
        :root{font:16px/1.5 system-ui,sans-serif;color:#192b3a;background:#f3f6f8}body{margin:0}header{background:#153b50;color:#fff;padding:1rem max(1rem,calc((100% - 1100px)/2))}header a{color:#fff;margin-right:1rem;text-decoration:none}main{max-width:1100px;margin:2rem auto;padding:0 1rem}.toolbar,.cards{display:flex;gap:1rem;flex-wrap:wrap;align-items:stretch}.toolbar{justify-content:space-between;align-items:end;background:#fff;padding:1rem;border:1px solid #dce4e9;border-radius:10px}.toolbar label{display:block;font-weight:600}.toolbar input,.toolbar button{font:inherit;padding:.55rem;border:1px solid #b7c7d1;border-radius:5px}.toolbar button{background:#153b50;color:#fff;cursor:pointer}.cards{margin:1.25rem 0}.metric,.chart{background:#fff;border:1px solid #dce4e9;border-radius:10px;padding:1.1rem}.metric{flex:1 1 220px}.metric h2{font-size:1rem;margin:0;color:#52616b}.value{font-size:1.8rem;font-weight:700;margin:.4rem 0}.metric a{color:#075985}.chart{margin-top:1rem}.bar-row{display:grid;grid-template-columns:minmax(90px,130px) 1fr minmax(90px,140px);gap:.75rem;align-items:center;margin:.7rem 0}.bar-track{height:18px;background:#edf3f6;border-radius:9px;overflow:hidden}.bar{height:100%;background:#167c80;border-radius:9px;min-width:2px}.muted{color:#52616b}.empty{padding:1rem;background:#f7fafb;border-radius:6px}@media(max-width:600px){.bar-row{grid-template-columns:80px 1fr}.bar-row strong{grid-column:2}}
    </style>
</head>
<body>
<header><nav aria-label="Navigation principale"><a href="/tableau-de-bord" aria-current="page">Tableau de bord</a><a href="/books">Livres</a><a href="/categories">Catégories</a><a href="/commandes">Commandes</a><a href="/members">Clients</a><a href="/utilisateurs">Utilisateurs</a><a href="/corbeille">Corbeille</a><a href="/mon-profil">Mon profil</a></nav></header>
<main>
    <h1>Tableau de bord</h1>
    <form class="toolbar" method="get" action="/tableau-de-bord">
        <div><label for="date_from">Période du</label><input id="date_from" name="date_from" type="date" required value="<?= $e($dateFrom) ?>"></div>
        <div><label for="date_to">au</label><input id="date_to" name="date_to" type="date" required value="<?= $e($dateTo) ?>"></div>
        <button type="submit">Afficher la période</button>
        <span class="muted">Les dates choisies filtrent le chiffre d’affaires et les commandes en attente.</span>
    </form>
    <section class="cards" aria-label="Indicateurs">
        <article class="metric"><h2>Commandes du jour</h2><p class="value"><?= (int) $todayOrders ?></p><a href="/commandes?date_from=<?= $e(date('Y-m-d')) ?>&date_to=<?= $e(date('Y-m-d')) ?>">Voir la liste du jour</a></article>
        <article class="metric"><h2>Chiffre d’affaires traité</h2><p class="value"><?= $e($money((float) $revenue)) ?></p><p class="muted"><?= (int) $processedOrders ?> commande(s) traitée(s) sur la période</p><a href="/commandes?status=traitee&amp;date_from=<?= $e($dateFrom) ?>&amp;date_to=<?= $e($dateTo) ?>">Voir les commandes incluses</a></article>
        <article class="metric"><h2>Commandes en attente</h2><p class="value"><?= (int) $pendingOrders ?></p><a href="/commandes?status=envoyee&amp;date_from=<?= $e($dateFrom) ?>&amp;date_to=<?= $e($dateTo) ?>">Voir les commandes en attente</a></article>
    </section>
    <section class="chart" aria-labelledby="chart-title">
        <h2 id="chart-title">Chiffre d’affaires par jour</h2>
        <p class="muted">Somme des commandes traitées, du <?= $e(date('d/m/Y', strtotime($dateFrom))) ?> au <?= $e(date('d/m/Y', strtotime($dateTo))) ?>.</p>
        <?php if ($chart === []): ?><p class="empty">Aucune commande traitée sur cette période.</p><?php else: ?>
            <?php foreach ($chart as $point): $amount = (float) $point['revenue']; $width = $chartMax > 0 ? max(1, (int) round($amount * 100 / $chartMax)) : 0; ?>
                <div class="bar-row"><span><?= $e(date('d/m/Y', strtotime($point['day']))) ?></span><div class="bar-track" role="img" aria-label="<?= $e($money($amount)) ?>"><div class="bar" style="width:<?= $width ?>%"></div></div><strong><?= $e($money($amount)) ?></strong></div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>

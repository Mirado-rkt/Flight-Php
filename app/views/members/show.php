<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$date = static function ($value) use ($e): string {
    return $value ? $e(date('d/m/Y', strtotime($value))) : '—';
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($member['first_name'] . ' ' . $member['last_name']) ?> — Adhérent</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:1000px;margin:2rem auto;padding:0 1rem}a{color:#075985}.back{display:inline-block;margin-bottom:1rem}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem;margin:1rem 0;overflow-x:auto}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:1rem}.label{color:#52616b;font-size:.9rem}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e5eaee}th{white-space:nowrap}.badge{display:inline-block;border-radius:99px;padding:.15rem .6rem;background:#e0f2fe}.inactive{background:#fee2e2}
    </style>
</head>
<body>
<?php $activeNav = 'members'; require __DIR__ . '/../partials/navbar.php'; ?>
<main>
    <?php $breadcrumbs = [['label' => 'Clients', 'url' => '/members'], ['label' => $member['first_name'] . ' ' . $member['last_name']]]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1><?= $e($member['first_name'] . ' ' . $member['last_name']) ?></h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <p><a href="/adherents/<?= (int) $member['id'] ?>/modifier">Modifier la fiche</a></p>
    <form method="post" action="/adherents/<?= (int) $member['id'] ?>/supprimer" onsubmit="return confirm('Archiver cet adhérent ? Son historique d’emprunts sera conservé.')">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button type="submit">Supprimer l’adhérent</button>
    </form>

    <section class="card" aria-labelledby="member-info">
        <h2 id="member-info">Informations de l’adhérent</h2>
        <div class="grid">
            <div><div class="label">E-mail</div><?= $member['email'] ? $e($member['email']) : '—' ?></div>
            <div><div class="label">Téléphone</div><?= $member['phone'] ? $e($member['phone']) : '—' ?></div>
            <div><div class="label">Adresse</div><?= $member['address'] ? nl2br($e($member['address'])) : '—' ?></div>
            <div><div class="label">Inscrit le</div><?= $date($member['registered_on']) ?></div>
            <div><div class="label">Statut</div><span class="badge <?= (int) $member['is_active'] ? '' : 'inactive' ?>"><?= (int) $member['is_active'] ? 'Actif' : 'Inactif' ?></span></div>
        </div>
    </section>

    <section class="card" aria-labelledby="orders-active">
        <h2 id="orders-active">Commandes en cours (<?= count($member['active_orders']) ?>)</h2>
        <?php if ($member['active_orders']): ?>
            <table><thead><tr><th>Commande</th><th>Date</th><th>Lignes</th><th>Total</th><th>Utilisateur</th><th>Statut</th></tr></thead><tbody>
            <?php foreach ($member['active_orders'] as $order): ?>
                <tr><td><a href="/commandes/<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td><td><?= $date($order['ordered_at']) ?></td><td><?= (int) $order['line_count'] ?></td><td><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td><td><?= $e($order['user_name']) ?></td><td><?= $e($order['status']) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        <?php else: ?><p>Aucune commande en cours.</p><?php endif; ?>
    </section>

    <section class="card" aria-labelledby="orders-history">
        <h2 id="orders-history">Historique des commandes</h2>
        <?php if ($member['orders']): ?>
            <table><thead><tr><th>Commande</th><th>Date</th><th>Lignes</th><th>Total</th><th>Utilisateur</th><th>Statut</th></tr></thead><tbody>
            <?php foreach ($member['orders'] as $order): ?>
                <tr><td><a href="/commandes/<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td><td><?= $date($order['ordered_at']) ?></td><td><?= (int) $order['line_count'] ?></td><td><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td><td><?= $e($order['user_name']) ?></td><td><?= $e($order['status']) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        <?php else: ?><p>Aucune commande enregistrée.</p><?php endif; ?>
    </section>
</main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

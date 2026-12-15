<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$date = static function ($value) use ($e): string {
    return $value ? $e(date('d/m/Y', strtotime($value))) : '—';
};
$statusLabels = ['envoyee' => 'Envoyée', 'traitee' => 'Traitée', 'annulee' => 'Annulée'];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($member['first_name'] . ' ' . $member['last_name']) ?> — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'members'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <?php $breadcrumbs = [['label' => 'Clients', 'url' => '/members'], ['label' => $member['first_name'] . ' ' . $member['last_name']]]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <div class="page-header">
        <div>
            <h1><?= $e($member['first_name'] . ' ' . $member['last_name']) ?></h1>
            <p class="page-subtitle">Fiche client et historique des commandes.</p>
        </div>
        <div class="actions-row" style="margin:0;">
            <a class="btn btn-secondary" href="/adherents/<?= (int) $member['id'] ?>/modifier">Modifier la fiche</a>
            <form method="post" action="/adherents/<?= (int) $member['id'] ?>/supprimer" onsubmit="return confirm('Archiver ce client ? Son historique de commandes sera conservé.')">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <button type="submit" class="btn btn-danger">Supprimer le client</button>
            </form>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <section class="card" aria-labelledby="member-info">
        <h2 id="member-info">Informations du client</h2>
        <div class="detail-grid">
            <div class="detail-item"><div class="detail-label">E-mail</div><div class="detail-value"><?= $member['email'] ? $e($member['email']) : '—' ?></div></div>
            <div class="detail-item"><div class="detail-label">Téléphone</div><div class="detail-value num"><?= $member['phone'] ? $e($member['phone']) : '—' ?></div></div>
            <div class="detail-item"><div class="detail-label">Adresse</div><div class="detail-value"><?= $member['address'] ? nl2br($e($member['address'])) : '—' ?></div></div>
            <div class="detail-item"><div class="detail-label">Inscrit le</div><div class="detail-value num"><?= $date($member['registered_on']) ?></div></div>
            <div class="detail-item"><div class="detail-label">Statut</div><div class="detail-value"><span class="badge <?= (int) $member['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= (int) $member['is_active'] ? 'Actif' : 'Inactif' ?></span></div></div>
        </div>
    </section>

    <section class="card" aria-labelledby="orders-active">
        <h2 id="orders-active">Commandes en cours (<?= count($member['active_orders']) ?>)</h2>
        <?php if ($member['active_orders']): ?>
            <div class="table-wrap" style="border:0;">
                <table class="data-table table-responsive">
                    <thead><tr><th>Commande</th><th>Date</th><th>Lignes</th><th>Total</th><th>Utilisateur</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach ($member['active_orders'] as $order): ?>
                        <tr>
                            <td data-label="Commande"><a href="/commandes/<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td>
                            <td data-label="Date"><?= $date($order['ordered_at']) ?></td>
                            <td data-label="Lignes" class="num"><?= (int) $order['line_count'] ?></td>
                            <td data-label="Total" class="num"><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                            <td data-label="Utilisateur"><?= $e($order['user_name']) ?></td>
                            <td data-label="Statut"><span class="badge <?= $e($order['status']) ?>"><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?><div class="empty-state"><p>Aucune commande en cours.</p></div><?php endif; ?>
    </section>

    <section class="card" aria-labelledby="orders-history">
        <h2 id="orders-history">Historique des commandes</h2>
        <?php if ($member['orders']): ?>
            <div class="table-wrap" style="border:0;">
                <table class="data-table table-responsive">
                    <thead><tr><th>Commande</th><th>Date</th><th>Lignes</th><th>Total</th><th>Utilisateur</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach ($member['orders'] as $order): ?>
                        <tr>
                            <td data-label="Commande"><a href="/commandes/<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td>
                            <td data-label="Date"><?= $date($order['ordered_at']) ?></td>
                            <td data-label="Lignes" class="num"><?= (int) $order['line_count'] ?></td>
                            <td data-label="Total" class="num"><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                            <td data-label="Utilisateur"><?= $e($order['user_name']) ?></td>
                            <td data-label="Statut"><span class="badge <?= $e($order['status']) ?>"><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?><div class="empty-state"><p>Aucune commande enregistrée.</p></div><?php endif; ?>
    </section>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

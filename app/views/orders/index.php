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
        .table-wrap { overflow-x: auto; background: white; border: 1px solid #dce4e9; border-radius: .65rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: .85rem 1rem; border-bottom: 1px solid #e7edf0; }
        th { background: #edf3f6; }
        .badge { display: inline-block; padding: .2rem .6rem; border-radius: 99px; background: #e0f2fe; font-size: .85rem; }
        .badge.annulee { background: #fee2e2; color: #842d2d; }
        .badge.traitee { background: #e6f4ec; color: #215c38; }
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
        <?php if (!$isStaff): ?><a href="/commandes/nouvelle">+ Nouvelle commande</a><?php endif; ?>
        <?php if ($isStaff): ?><a href="/members">Clients</a><?php endif; ?>
        <span><?= $e($user['full_name'] ?? '') ?> (<?= $e($user['role'] ?? '') ?>)</span>
    </nav>
</header>
<main>
    <h1><?= $isStaff ? 'Toutes les commandes' : 'Mes commandes' ?></h1>
    <?php if (!empty($success)): ?><p class="success" role="status"><?= $e($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <?php if ($orders === []): ?>
        <p>Aucune commande enregistrée.<?php if (!$isStaff): ?> <a href="/commandes/nouvelle">Passer une commande</a>.<?php endif; ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Date</th><th>Client</th><th>Utilisateur</th><th>Lignes</th><th>Total</th><th>Statut</th><th>Détail</th></tr>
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
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>

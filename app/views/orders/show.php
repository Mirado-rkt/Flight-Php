<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$statusLabels = [
    'envoyee' => 'Envoyée',
    'traitee' => 'Traitée',
    'annulee' => 'Annulée',
];
$isSent = $order['status'] === 'envoyee';
$canModify = $isSent && !$isStaff && (int) $order['user_id'] === (int) ($user['id'] ?? 0);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Commande #<?= (int) $order['id'] ?> — Librairie</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:960px;margin:2rem auto;padding:0 1rem}a{color:#075985}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem;margin:1rem 0}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:1rem}.label{color:#52616b;font-size:.9rem}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e5eaee}button{font:inherit;padding:.45rem .8rem;border-radius:6px;border:0;background:#075985;color:#fff;cursor:pointer}button.qty{padding:.25rem .6rem;background:#e2e8f0;color:#17212b;font-weight:700}button.danger{background:#a11616}.qty-control{display:inline-flex;align-items:center;gap:.45rem}.success{padding:.75rem;background:#e6f4ec;color:#215c38;border-radius:6px}.error{padding:.75rem;background:#fee2e2;color:#842d2d;border-radius:6px}.actions{display:flex;gap:.75rem;flex-wrap:wrap;margin:1rem 0}
    </style>
</head>
<body>
<?php $activeNav = 'orders'; require __DIR__ . '/../partials/navbar.php'; ?>
<main>
    <?php $breadcrumbs = [['label' => $isStaff ? 'Commandes' : 'Mes commandes', 'url' => '/commandes'], ['label' => 'Commande #' . (int) $order['id']]]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1>Commande #<?= (int) $order['id'] ?></h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <section class="card">
        <h2>Informations générales</h2>
        <div class="grid">
            <div><div class="label">Client</div><?= $e($order['first_name'] . ' ' . $order['last_name']) ?></div>
            <div><div class="label">Créée par</div><?= $e($order['user_name']) ?></div>
            <div><div class="label">Date</div><?= $e(date('d/m/Y', strtotime($order['ordered_at']))) ?></div>
            <div><div class="label">Statut</div><strong><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></strong></div>
            <div><div class="label">Total</div><strong><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</strong></div>
        </div>
        <?php if (!empty($order['notes'])): ?><p><strong>Notes :</strong> <?= $e($order['notes']) ?></p><?php endif; ?>

        <div class="actions">
            <?php if ($isStaff && $isSent && !empty($order['lines'])): ?>
                <form method="post" action="/commandes/<?= (int) $order['id'] ?>/statut">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="status" value="traitee">
                    <button type="submit">Valider (marquer traitée)</button>
                </form>
            <?php endif; ?>
            <?php if ($isStaff && in_array($order['status'], ['envoyee', 'traitee'], true)): ?>
                <form method="post" action="/commandes/<?= (int) $order['id'] ?>/statut" onsubmit="return confirm('Annuler cette commande ?')">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="status" value="annulee">
                    <button type="submit" class="danger">Annuler la commande</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <h2>Lignes de commande</h2>
        <?php if (empty($order['lines'])): ?>
            <p>Aucune ligne dans cette commande.<?php if ($canModify): ?> <a href="/books">Ajouter un livre depuis le catalogue</a>.<?php endif; ?></p>
        <?php else: ?>
            <table>
                <thead><tr><th>Livre</th><th>Auteur</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th><?php if ($canModify): ?><th>Action</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($order['lines'] as $line): ?>
                        <tr>
                            <td><a href="/livres/<?= (int) $line['book_id'] ?>"><?= $e($line['title']) ?></a></td>
                            <td><?= $e($line['author']) ?></td>
                            <td>
                                <?php if ($canModify): ?>
                                    <div class="qty-control">
                                        <form method="post" action="/commandes/<?= (int) $order['id'] ?>/lignes/<?= (int) $line['id'] ?>/quantite">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                            <input type="hidden" name="delta" value="-1">
                                            <button type="submit" class="qty" aria-label="Diminuer la quantité">-</button>
                                        </form>
                                        <span><?= (int) $line['quantity'] ?></span>
                                        <form method="post" action="/commandes/<?= (int) $order['id'] ?>/lignes/<?= (int) $line['id'] ?>/quantite">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                            <input type="hidden" name="delta" value="1">
                                            <button type="submit" class="qty" aria-label="Augmenter la quantité">+</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <?= (int) $line['quantity'] ?>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format((float) $line['unit_price'], 0, ',', ' ') ?> Ar</td>
                            <td><?= number_format((float) $line['line_total'], 0, ',', ' ') ?> Ar</td>
                            <?php if ($canModify): ?>
                                <td>
                                    <form method="post" action="/commandes/<?= (int) $order['id'] ?>/lignes/<?= (int) $line['id'] ?>/supprimer">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="danger">Retirer</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($canModify): ?>
                <p style="margin-top:1rem"><a href="/books">+ Ajouter un autre livre depuis le catalogue</a></p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

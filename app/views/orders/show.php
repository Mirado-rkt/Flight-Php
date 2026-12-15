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
    <title>Commande #<?= (int) $order['id'] ?> — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'orders'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <?php $breadcrumbs = [['label' => $isStaff ? 'Commandes' : 'Mes commandes', 'url' => '/commandes'], ['label' => 'Commande #' . (int) $order['id']]]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <div class="page-header">
        <div>
            <h1>Commande #<?= (int) $order['id'] ?></h1>
            <p class="page-subtitle">Passée le <?= $e(date('d/m/Y', strtotime($order['ordered_at']))) ?></p>
        </div>
        <div class="actions-row" style="margin:0;">
            <?php if ($isStaff && $isSent && !empty($order['lines'])): ?>
                <form method="post" action="/commandes/<?= (int) $order['id'] ?>/statut">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="status" value="traitee">
                    <button type="submit" class="btn btn-primary">Valider (marquer traitée)</button>
                </form>
            <?php endif; ?>
            <?php if ($isStaff && in_array($order['status'], ['envoyee', 'traitee'], true)): ?>
                <form method="post" action="/commandes/<?= (int) $order['id'] ?>/statut" onsubmit="return confirm('Annuler cette commande ?')">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="status" value="annulee">
                    <button type="submit" class="btn btn-danger">Annuler la commande</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <section class="card">
        <h2>Informations générales</h2>
        <div class="detail-grid">
            <div class="detail-item"><div class="detail-label">Client</div><div class="detail-value"><?= $e($order['first_name'] . ' ' . $order['last_name']) ?></div></div>
            <div class="detail-item"><div class="detail-label">Créée par</div><div class="detail-value"><?= $e($order['user_name']) ?></div></div>
            <div class="detail-item"><div class="detail-label">Date</div><div class="detail-value"><?= $e(date('d/m/Y', strtotime($order['ordered_at']))) ?></div></div>
            <div class="detail-item"><div class="detail-label">Statut</div><div class="detail-value"><span class="badge <?= $e($order['status']) ?>"><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></span></div></div>
            <div class="detail-item"><div class="detail-label">Total</div><div class="detail-value num"><strong><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</strong></div></div>
        </div>
        <?php if (!empty($order['notes'])): ?><p style="margin-top:1rem;"><strong>Notes :</strong> <?= $e($order['notes']) ?></p><?php endif; ?>
    </section>

    <section class="card">
        <h2>Historique des statuts</h2>
        <?php if (empty($order['status_history'])): ?>
            <p class="muted">Aucun changement de statut enregistré depuis la création de la commande.</p>
        <?php else: ?>
            <ol class="status-history">
                <?php foreach ($order['status_history'] as $change): ?>
                    <li>
                        <strong><?= $e($statusLabels[$change['old_status']] ?? $change['old_status']) ?></strong>
                        <span aria-hidden="true">→</span>
                        <strong><?= $e($statusLabels[$change['new_status']] ?? $change['new_status']) ?></strong>
                        <span class="muted">le <?= $e(date('d/m/Y à H:i', strtotime($change['created_at']))) ?> par <?= $e($change['user_name'] ?? 'Compte supprimé') ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Lignes de commande</h2>
        <?php if (empty($order['lines'])): ?>
            <div class="empty-state">
                <p>Aucune ligne dans cette commande.<?php if ($canModify): ?> <a href="/books">Ajouter un livre depuis le catalogue</a>.<?php endif; ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrap" style="border:0;">
                <table class="data-table table-responsive">
                    <thead><tr><th>Livre</th><th>Auteur</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th><?php if ($canModify): ?><th>Action</th><?php endif; ?></tr></thead>
                    <tbody>
                        <?php foreach ($order['lines'] as $line): ?>
                            <tr>
                                <td data-label="Livre"><a href="/livres/<?= (int) $line['book_id'] ?>"><strong><?= $e($line['title']) ?></strong></a></td>
                                <td data-label="Auteur"><?= $e($line['author']) ?></td>
                                <td data-label="Quantité">
                                    <?php if ($canModify): ?>
                                        <div class="qty-control">
                                            <form method="post" action="/commandes/<?= (int) $order['id'] ?>/lignes/<?= (int) $line['id'] ?>/quantite">
                                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="delta" value="-1">
                                                <button type="submit" class="btn-qty" aria-label="Diminuer la quantité">−</button>
                                            </form>
                                            <span class="num"><strong><?= (int) $line['quantity'] ?></strong></span>
                                            <form method="post" action="/commandes/<?= (int) $order['id'] ?>/lignes/<?= (int) $line['id'] ?>/quantite">
                                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                                <input type="hidden" name="delta" value="1">
                                                <button type="submit" class="btn-qty" aria-label="Augmenter la quantité">+</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="num"><?= (int) $line['quantity'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Prix unitaire" class="num"><?= number_format((float) $line['unit_price'], 0, ',', ' ') ?> Ar</td>
                                <td data-label="Sous-total" class="num"><strong><?= number_format((float) $line['line_total'], 0, ',', ' ') ?> Ar</strong></td>
                                <?php if ($canModify): ?>
                                    <td data-label="Action">
                                        <form method="post" action="/commandes/<?= (int) $order['id'] ?>/lignes/<?= (int) $line['id'] ?>/supprimer">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Retirer</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($canModify): ?>
                <div class="actions-row">
                    <a class="btn btn-secondary" href="/books">+ Ajouter un autre livre depuis le catalogue</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

<?php
$e = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); };
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon panier — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'cart'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <?php $breadcrumbs = [['label' => 'Livres', 'url' => '/books'], ['label' => 'Mon panier']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <div class="page-header">
        <div><h1>Mon panier</h1><p class="page-subtitle">Ajustez les quantités avant d’envoyer votre commande.</p></div>
        <a class="btn btn-secondary" href="/books">Continuer mes achats</a>
    </div>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?php if ($items === []): ?>
        <div class="empty-state"><p>Votre panier est vide.</p><a class="btn btn-primary" href="/books">Parcourir les livres</a></div>
    <?php else: ?>
        <section class="card">
            <form id="cart-update" method="post" action="/panier/mettre-a-jour">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            </form>
            <div class="table-wrap" style="border:0;">
                <table class="data-table table-responsive">
                    <thead><tr><th>Livre</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): $book = $item['book']; ?>
                        <tr>
                            <td data-label="Livre">
                                <?php if ($book !== null): ?><a href="/livres/<?= (int) $book['id'] ?>"><strong><?= $e($book['title']) ?></strong></a><br><small class="muted"><?= $e($book['author']) ?></small>
                                <?php else: ?><strong>Livre indisponible</strong><?php endif; ?>
                            </td>
                            <td data-label="Prix unitaire" class="num"><?= $book === null ? '—' : number_format((float) $book['price'], 0, ',', ' ') . ' Ar' ?></td>
                            <td data-label="Quantité">
                                <?php if ($book !== null): ?>
                                    <input type="number" form="cart-update" name="quantities[<?= (int) $book['id'] ?>]" min="0" max="<?= (int) $book['stock'] ?>" value="<?= (int) $item['quantity'] ?>" required aria-label="Quantité de <?= $e($book['title']) ?>">
                                    <small class="muted">Stock : <?= (int) $book['stock'] ?></small>
                                <?php else: ?><span><?= (int) $item['quantity'] ?></span><?php endif; ?>
                            </td>
                            <td data-label="Sous-total" class="num"><?= number_format((float) $item['line_total'], 0, ',', ' ') ?> Ar</td>
                            <td data-label="Action">
                                <form method="post" action="/panier/<?= (int) ($book['id'] ?? 0) ?>/retirer">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Retirer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="order-summary">
                <span>Total estimé</span>
                <strong class="num"><?= number_format((float) $total, 0, ',', ' ') ?> Ar</strong>
            </div>
            <button type="submit" form="cart-update" class="btn btn-secondary">Mettre à jour le panier</button>
        </section>
        <form class="card" method="post" action="/panier/commander" data-connection-guard>
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="field">
                <label for="notes">Note pour la commande (facultatif)</label>
                <textarea id="notes" name="notes" maxlength="1000"></textarea>
            </div>
            <button type="submit" class="btn btn-primary"<?= array_filter($items, static function ($item): bool { return $item['book'] === null; }) !== [] ? ' disabled' : '' ?>>Envoyer la commande</button>
        </form>
    <?php endif; ?>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

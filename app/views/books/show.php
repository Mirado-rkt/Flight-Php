<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$date = static function ($value) use ($e): string {
    return $value ? $e(date('d/m/Y', strtotime($value))) : '—';
};
$canManage = in_array($_SESSION['user']['role'] ?? '', ['gestionnaire', 'administrateur'], true);
$statusLabels = ['envoyee' => 'Envoyée', 'traitee' => 'Traitée', 'annulee' => 'Annulée'];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($book['title']) ?> — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'books'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <?php $breadcrumbs = [['label' => 'Livres', 'url' => '/books'], ['label' => $book['title']]]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <div class="page-header">
        <div>
            <h1><?= $e($book['title']) ?></h1>
            <p class="page-subtitle"><?= $e($book['author']) ?></p>
        </div>
        <div class="actions-row" style="margin:0;">
            <?php if (!$canManage): ?>
                <form method="post" action="/livres/<?= (int) $book['id'] ?>/ajouter-commande">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <label for="cart-quantity">Quantité</label>
                    <input id="cart-quantity" name="quantity" type="number" min="1" max="<?= (int) $book['stock'] ?>" value="1" required>
                    <button type="submit" class="btn btn-primary">Ajouter au panier</button>
                </form>
            <?php endif; ?>
            <?php if ($canManage): ?>
                <a class="btn btn-secondary" href="/livres/<?= (int) $book['id'] ?>/modifier">Modifier ce livre</a>
                <form method="post" action="/livres/<?= (int) $book['id'] ?>/supprimer" onsubmit="return confirm('Archiver ce livre ?')">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <button type="submit" class="btn btn-danger">Supprimer le livre</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <section class="card" aria-labelledby="book-info">
        <h2 id="book-info">Informations du livre</h2>
        <div class="detail-grid">
            <div class="detail-item"><div class="detail-label">Auteur</div><div class="detail-value"><?= $e($book['author']) ?></div></div>
            <div class="detail-item"><div class="detail-label">Catégorie</div><div class="detail-value"><?= $book['category_name'] ? $e($book['category_name']) : '—' ?></div></div>
            <div class="detail-item"><div class="detail-label">ISBN</div><div class="detail-value num"><?= $book['isbn'] ? $e($book['isbn']) : '—' ?></div></div>
            <div class="detail-item"><div class="detail-label">Éditeur</div><div class="detail-value"><?= $book['publisher'] ? $e($book['publisher']) : '—' ?></div></div>
            <div class="detail-item"><div class="detail-label">Année de publication</div><div class="detail-value num"><?= $book['published_year'] ? (int) $book['published_year'] : '—' ?></div></div>
            <div class="detail-item"><div class="detail-label">Prix unitaire</div><div class="detail-value num"><strong><?= number_format((float) $book['price'], 0, ',', ' ') ?> Ar</strong></div></div>
            <?php if ($canManage): ?>
                <div class="detail-item"><div class="detail-label">Stock disponible</div><div class="detail-value num"><strong><?= (int) $book['stock'] ?> unité(s)</strong></div></div>
            <?php endif; ?>
        </div>
        <?php if ($book['description']): ?>
            <h3>Description</h3>
            <div class="description"><?= $e($book['description']) ?></div>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="history">
        <h2 id="history">Historique des commandes</h2>
        <?php if (!empty($book['order_history'])): ?>
            <div class="table-wrap" style="border:0;">
                <table class="data-table table-responsive">
                    <thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach ($book['order_history'] as $row): ?>
                        <tr>
                            <td data-label="Commande"><a href="/commandes/<?= (int) $row['order_id'] ?>">#<?= (int) $row['order_id'] ?></a></td>
                            <td data-label="Client"><?= $e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td data-label="Date"><?= $date($row['ordered_at']) ?></td>
                            <td data-label="Quantité" class="num"><?= (int) $row['quantity'] ?></td>
                            <td data-label="Prix unitaire" class="num"><?= number_format((float) $row['unit_price'], 0, ',', ' ') ?> Ar</td>
                            <td data-label="Sous-total" class="num"><?= number_format((float) $row['line_total'], 0, ',', ' ') ?> Ar</td>
                            <td data-label="Statut"><span class="badge <?= $e($row['order_status']) ?>"><?= $e($statusLabels[$row['order_status']] ?? $row['order_status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state"><p>Aucune commande enregistrée pour ce livre.</p></div>
        <?php endif; ?>
    </section>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

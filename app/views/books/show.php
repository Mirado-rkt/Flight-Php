<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$date = static function ($value) use ($e): string {
    return $value ? $e(date('d/m/Y', strtotime($value))) : '—';
};
$canManage = in_array($_SESSION['user']['role'] ?? '', ['gestionnaire', 'administrateur'], true);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($book['title']) ?> — Livre</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:1000px;margin:2rem auto;padding:0 1rem}a{color:#075985}.back{display:inline-block;margin-bottom:1rem}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem;margin:1rem 0;overflow-x:auto}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:1rem}.label{color:#52616b;font-size:.9rem}.availability{font-size:1.15rem;font-weight:650}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e5eaee}th{white-space:nowrap}.description{white-space:pre-wrap}.actions{display:flex;gap:1rem;align-items:center;flex-wrap:wrap;margin:.75rem 0}button{font:inherit;padding:.5rem .9rem;border-radius:6px;border:1px solid #075985;background:#075985;color:#fff;cursor:pointer}
    </style>
</head>
<body>
<?php $activeNav = 'books'; require __DIR__ . '/../partials/navbar.php'; ?>
<main>
    <?php $breadcrumbs = [['label' => 'Livres', 'url' => '/books'], ['label' => $book['title']]]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1><?= $e($book['title']) ?></h1>
    <div class="actions">
        <?php if (!$canManage): ?>
            <form method="post" action="/livres/<?= (int) $book['id'] ?>/ajouter-commande">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <button type="submit">Ajouter à la commande</button>
            </form>
        <?php endif; ?>
        <?php if ($canManage): ?>
            <a href="/livres/<?= (int) $book['id'] ?>/modifier">Modifier ce livre</a>
            <form method="post" action="/livres/<?= (int) $book['id'] ?>/supprimer" onsubmit="return confirm('Archiver ce livre ?')">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <button type="submit">Supprimer le livre</button>
            </form>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <section class="card" aria-labelledby="book-info">
        <h2 id="book-info">Informations du livre</h2>
        <div class="grid">
            <div><div class="label">Auteur</div><?= $e($book['author']) ?></div>
            <div><div class="label">Catégorie</div><?= $book['category_name'] ? $e($book['category_name']) : '—' ?></div>
            <div><div class="label">ISBN</div><?= $book['isbn'] ? $e($book['isbn']) : '—' ?></div>
            <div><div class="label">Éditeur</div><?= $book['publisher'] ? $e($book['publisher']) : '—' ?></div>
            <div><div class="label">Année de publication</div><?= $book['published_year'] ? (int) $book['published_year'] : '—' ?></div>
            <div><div class="label">Prix unitaire</div><span class="availability"><?= number_format((float) $book['price'], 0, ',', ' ') ?> Ar</span></div>
            <?php if ($canManage): ?>
                <div><div class="label">Stock disponible</div><span class="availability"><?= (int) $book['stock'] ?> unité(s)</span></div>
            <?php endif; ?>
        </div>
        <?php if ($book['description']): ?><h3>Description</h3><div class="description"><?= $e($book['description']) ?></div><?php endif; ?>
    </section>

    <section class="card" aria-labelledby="history">
        <h2 id="history">Historique des commandes</h2>
        <?php if (!empty($book['order_history'])): ?>
            <table><thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th><th>Statut</th></tr></thead><tbody>
            <?php foreach ($book['order_history'] as $row): ?>
                <tr>
                    <td><a href="/commandes/<?= (int) $row['order_id'] ?>">#<?= (int) $row['order_id'] ?></a></td>
                    <td><?= $e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td><?= $date($row['ordered_at']) ?></td>
                    <td><?= (int) $row['quantity'] ?></td>
                    <td><?= number_format((float) $row['unit_price'], 0, ',', ' ') ?> Ar</td>
                    <td><?= number_format((float) $row['line_total'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $e($row['order_status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        <?php else: ?><p>Aucune commande enregistrée pour ce livre.</p><?php endif; ?>
    </section>
</main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

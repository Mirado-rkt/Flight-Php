<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$data = $data ?? [];
$errors = $errors ?? [];
$quantities = $data['quantities'] ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nouvelle commande — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'orders-create'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <?php $breadcrumbs = [['label' => 'Mes commandes', 'url' => '/commandes'], ['label' => 'Passer une commande']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1>Passer une commande</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form class="card" method="post" action="/commandes" data-order-create-form>
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <p class="muted" style="margin-top:0;">Commande pour votre compte : <strong><?= $e($user['full_name'] ?? '') ?></strong></p>

        <div class="field" style="max-width:260px;">
            <label for="ordered_at">Date de commande *</label>
            <input id="ordered_at" name="ordered_at" type="date" required value="<?= $e($data['ordered_at'] ?? date('Y-m-d')) ?>">
            <?php if (isset($errors['ordered_at'])): ?><small class="field-error"><?= $e($errors['ordered_at']) ?></small><?php endif; ?>
        </div>

        <h2>Lignes de commande (livres)</h2>
        <?php if (isset($errors['lines'])): ?><p class="flash-msg flash-error" role="alert"><span aria-hidden="true">⚠</span><span><?= $e($errors['lines']) ?></span></p><?php endif; ?>
        <div class="table-wrap" style="margin:.75rem 0 1rem;">
            <table class="data-table table-responsive">
                <thead>
                    <tr><th>Livre</th><th>Catégorie</th><th>Prix unitaire</th><th>Disponibilité</th><th>Quantité</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <?php $bookId = (int) $book['id']; ?>
                        <tr>
                            <td data-label="Livre"><strong><?= $e($book['title']) ?></strong><br><small class="muted"><?= $e($book['author']) ?></small></td>
                            <td data-label="Catégorie"><?= $e($book['category_name']) ?></td>
                            <td data-label="Prix unitaire" class="num"><?= number_format((float) $book['price'], 0, ',', ' ') ?> Ar</td>
                            <td data-label="Disponibilité">
                                <?php if ((int) $book['stock'] > 0): ?>
                                    <span class="badge badge-success">Disponible</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Indisponible</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Quantité">
                                <input type="number" name="quantities[<?= $bookId ?>]" min="0" value="<?= $e($quantities[$bookId] ?? 0) ?>" data-unit-price="<?= $e((float) $book['price']) ?>" style="width:90px">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="order-summary">
            <span>Aperçu : <strong class="num" data-order-count>0</strong> livre(s)</span>
            <span>Total estimé : <strong class="num" data-order-total>0 Ar</strong></span>
        </div>

        <div class="field">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" maxlength="1000"><?= $e($data['notes'] ?? '') ?></textarea>
            <?php if (isset($errors['notes'])): ?><small class="field-error"><?= $e($errors['notes']) ?></small><?php endif; ?>
        </div>

        <div class="actions-row">
            <button type="submit" class="btn btn-primary">Envoyer la commande</button>
            <a class="btn btn-secondary" href="/commandes">Annuler</a>
        </div>
    </form>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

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
    <title>Nouvelle commande — Librairie</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:920px;margin:2rem auto;padding:0 1rem}a{color:#075985}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem}.field{margin:1rem 0}label{display:block;font-weight:600;margin-bottom:.3rem}input,select,textarea,button{box-sizing:border-box;font:inherit;padding:.55rem;border:1px solid #aebdc6;border-radius:6px}select,textarea,input[type="date"]{width:100%}table{width:100%;border-collapse:collapse;margin:1rem 0}th,td{text-align:left;padding:.65rem;border-bottom:1px solid #e5eaee}button{background:#075985;color:white;border:0;cursor:pointer;margin-right:.5rem}button.secondary{background:#52616b}.error{color:#a11616;display:block;margin-top:.25rem}.links{display:flex;gap:1rem;flex-wrap:wrap;margin:1rem 0}
    </style>
</head>
<body>
<?php $activeNav = 'orders-create'; require __DIR__ . '/../partials/navbar.php'; ?>
<main>
    <?php $breadcrumbs = [['label' => 'Mes commandes', 'url' => '/commandes'], ['label' => 'Passer une commande']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1>Passer une commande</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form class="card" method="post" action="/commandes">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

        <?php if ($isStaff): ?>
            <div class="field">
                <label for="member_id">Client *</label>
                <select id="member_id" name="member_id" required>
                    <option value="">Choisir un client</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?= (int) $member['id'] ?>"<?= (string) ($data['member_id'] ?? '') === (string) $member['id'] ? ' selected' : '' ?>>
                            <?= $e($member['last_name'] . ' ' . $member['first_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['member_id'])): ?><small class="error"><?= $e($errors['member_id']) ?></small><?php endif; ?>
            </div>
        <?php else: ?>
            <p>Commande pour votre compte : <strong><?= $e($user['full_name'] ?? '') ?></strong></p>
        <?php endif; ?>

        <div class="field">
            <label for="ordered_at">Date de commande *</label>
            <input id="ordered_at" name="ordered_at" type="date" required value="<?= $e($data['ordered_at'] ?? date('Y-m-d')) ?>">
            <?php if (isset($errors['ordered_at'])): ?><small class="error"><?= $e($errors['ordered_at']) ?></small><?php endif; ?>
        </div>

        <h2>Lignes de commande (livres)</h2>
        <?php if (isset($errors['lines'])): ?><small class="error"><?= $e($errors['lines']) ?></small><?php endif; ?>
        <table>
            <thead>
                <tr><th>Livre</th><th>Catégorie</th><th>Prix unitaire</th><th>Disponibilité</th><th>Quantité</th></tr>
            </thead>
            <tbody>
                <?php foreach ($books as $book): ?>
                    <?php $bookId = (int) $book['id']; ?>
                    <tr>
                        <td><strong><?= $e($book['title']) ?></strong><br><small><?= $e($book['author']) ?></small></td>
                        <td><?= $e($book['category_name']) ?></td>
                        <td><?= number_format((float) $book['price'], 0, ',', ' ') ?> Ar</td>
                        <td><?= (int) $book['stock'] > 0 ? 'Disponible' : 'Indisponible' ?></td>
                        <td>
                            <input type="number" name="quantities[<?= $bookId ?>]" min="0" value="<?= $e($quantities[$bookId] ?? 0) ?>" style="width:90px">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="field">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" maxlength="1000"><?= $e($data['notes'] ?? '') ?></textarea>
            <?php if (isset($errors['notes'])): ?><small class="error"><?= $e($errors['notes']) ?></small><?php endif; ?>
        </div>

        <button type="submit">Envoyer la commande</button>
    </form>
</main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

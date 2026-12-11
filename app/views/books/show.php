<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$date = static function ($value) use ($e): string {
    return $value ? $e(date('d/m/Y', strtotime($value))) : '—';
};
$canManage = in_array($_SESSION['user']['role'] ?? '', ['gestionnaire', 'administrateur'], true);
$canBorrow = ($_SESSION['user']['role'] ?? '') === 'utilisateur';
$availableCopies = array_values(array_filter($book['copies'], static function (array $copy): bool {
    return $copy['status'] === 'disponible';
}));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($book['title']) ?> — Livre</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:1000px;margin:2rem auto;padding:0 1rem}a{color:#075985}.back{display:inline-block;margin-bottom:1rem}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem;margin:1rem 0;overflow-x:auto}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:1rem}.label{color:#52616b;font-size:.9rem}.availability{font-size:1.15rem;font-weight:650}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e5eaee}th{white-space:nowrap}.description{white-space:pre-wrap}
    </style>
</head>
<body>
<main>
    <a class="back" href="/books">← Retour à la liste des livres</a>
    <h1><?= $e($book['title']) ?></h1>
    <?php if ($canManage): ?>
        <p><a href="/livres/<?= (int) $book['id'] ?>/modifier">Modifier ce livre</a></p>
        <form method="post" action="/livres/<?= (int) $book['id'] ?>/supprimer" onsubmit="return confirm('Archiver ce livre ?')">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button type="submit">Supprimer le livre</button>
        </form>
    <?php endif; ?>
    <?php if (!empty($success)): ?><p role="status"><?= $e($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p role="alert"><?= $e($error) ?></p><?php endif; ?>

    <?php if ($canManage): ?>
        <section class="card" aria-labelledby="inventory-management">
            <h2 id="inventory-management">Gérer les exemplaires</h2>
            <p><?= (int) $book['available_count'] ?> disponible(s) sur <?= (int) $book['copy_count'] ?> enregistré(s).</p>
            <form method="post" action="/livres/<?= (int) $book['id'] ?>/exemplaires">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="total_copies">Nombre total d’exemplaires</label>
                <input id="total_copies" name="total_copies" type="number" min="<?= (int) ($book['copy_count'] - $book['available_count']) ?>" max="10000" required value="<?= (int) $book['copy_count'] ?>">
                <small>La réduction ne peut retirer que des exemplaires disponibles. Minimum : <?= (int) ($book['copy_count'] - $book['available_count']) ?> (exemplaires empruntés, en maintenance ou perdus conservés).</small>
                <button type="submit">Mettre à jour le stock</button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($canBorrow): ?>
        <p><a href="/mon-espace">Voir mes emprunts</a></p>
        <?php if ($availableCopies !== []): ?>
            <form method="post" action="/livres/<?= (int) $book['id'] ?>/emprunter">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="copy_id">Choisir un exemplaire</label>
                <select id="copy_id" name="copy_id" required>
                    <?php foreach ($availableCopies as $copy): ?>
                        <option value="<?= (int) $copy['id'] ?>"><?= $e($copy['inventory_code']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Emprunter ce livre</button>
            </form>
        <?php else: ?>
            <p>Aucun exemplaire n’est disponible pour le moment.</p>
        <?php endif; ?>
    <?php endif; ?>

    <section class="card" aria-labelledby="book-info">
        <h2 id="book-info">Informations du livre</h2>
        <div class="grid">
            <div><div class="label">Auteur</div><?= $e($book['author']) ?></div>
            <div><div class="label">Catégorie</div><?= $book['category_name'] ? $e($book['category_name']) : '—' ?></div>
            <div><div class="label">ISBN</div><?= $book['isbn'] ? $e($book['isbn']) : '—' ?></div>
            <div><div class="label">Éditeur</div><?= $book['publisher'] ? $e($book['publisher']) : '—' ?></div>
            <div><div class="label">Année de publication</div><?= $book['published_year'] ? (int) $book['published_year'] : '—' ?></div>
            <div><div class="label">Disponibilité</div><span class="availability"><?= (int) $book['available_count'] ?> disponible(s) sur <?= (int) $book['copy_count'] ?></span></div>
        </div>
        <?php if ($book['description']): ?><h3>Description</h3><div class="description"><?= $e($book['description']) ?></div><?php endif; ?>
    </section>

    <section class="card" aria-labelledby="copies">
        <h2 id="copies">Exemplaires (<?= (int) $book['copy_count'] ?>)</h2>
        <?php if ($book['copies']): ?>
            <table><thead><tr><th>Code inventaire</th><th>État</th></tr></thead><tbody>
            <?php foreach ($book['copies'] as $copy): ?>
                <tr><td><?= $e($copy['inventory_code']) ?></td><td><?= $e(ucfirst($copy['status'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        <?php else: ?><p>Aucun exemplaire enregistré pour ce livre.</p><?php endif; ?>
    </section>

    <section class="card" aria-labelledby="history">
        <h2 id="history">Historique des emprunts</h2>
        <?php if ($book['loan_history']): ?>
            <table><thead><tr><th>Prêt</th><th>Adhérent</th><th>Exemplaire</th><th>Emprunté le</th><th>À rendre le</th><th>Rendu le</th><th>État au retour</th></tr></thead><tbody>
            <?php foreach ($book['loan_history'] as $loan): ?>
                <tr><td><a href="/emprunts/<?= (int) $loan['loan_id'] ?>">#<?= (int) $loan['loan_id'] ?></a></td><td><?= $e($loan['first_name'] . ' ' . $loan['last_name']) ?></td><td><?= $e($loan['inventory_code']) ?></td><td><?= $date($loan['borrowed_at']) ?></td><td><?= $date($loan['due_at']) ?></td><td><?= $date($loan['returned_at']) ?></td><td><?= $loan['return_condition'] ? $e(ucfirst($loan['return_condition'])) : '—' ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        <?php else: ?><p>Aucun emprunt enregistré pour ce livre.</p><?php endif; ?>
    </section>
</main>
</body>
</html>

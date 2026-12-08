<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$date = static function ($value) use ($e): string {
    return $value ? $e(date('d/m/Y', strtotime($value))) : '—';
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes emprunts — Bibliothèque</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}header{background:#153b50;color:white;padding:1rem max(1rem,calc((100% - 1000px)/2))}header a{color:white;margin-right:1rem}main{max-width:1000px;margin:2rem auto;padding:0 1rem}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem;margin:1rem 0;overflow-x:auto}.success,.error{padding:.75rem;border-radius:7px}.success{background:#e6f4ec;color:#215c38}.error{background:#fee2e2;color:#991b1b}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e5eaee}th{white-space:nowrap}ul{margin:.25rem 0;padding-left:1.25rem}button{font:inherit;padding:.55rem .8rem;border:0;border-radius:6px;background:#075985;color:#fff;cursor:pointer}a{color:#075985}.badge{display:inline-block;padding:.15rem .6rem;border-radius:99px;background:#dcfce7;color:#166534}.late{background:#fee2e2;color:#991b1b}
    </style>
</head>
<body>
<header><nav><a href="/books">Catalogue</a><a href="/mon-espace" aria-current="page">Mes emprunts</a>
    <form method="post" action="/deconnexion" style="display:inline"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button type="submit">Déconnexion</button></form>
</nav></header>
<main>
    <h1>Bonjour <?= $e($_SESSION['user']['full_name'] ?? '') ?></h1>
    <p>Retrouvez vos emprunts et enregistrez le retour de vos livres.</p>
    <?php if (!empty($success)): ?><p class="success" role="status"><?= $e($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <?php if ($member === null): ?>
        <p class="card">Votre compte n’est pas associé à une fiche adhérent active. Contactez la bibliothèque.</p>
    <?php elseif ($loans === []): ?>
        <p class="card">Vous n’avez pas encore d’emprunt. Parcourez le <a href="/books">catalogue</a> pour choisir un livre.</p>
    <?php else: ?>
        <?php foreach ($loans as $loan): ?>
            <?php $isOverdue = $loan['status'] === 'ouvert' && $loan['due_at'] < date('Y-m-d'); ?>
            <section class="card" aria-labelledby="loan-<?= (int) $loan['id'] ?>">
                <h2 id="loan-<?= (int) $loan['id'] ?>">Emprunt #<?= (int) $loan['id'] ?></h2>
                <table>
                    <thead><tr><th>Emprunté le</th><th>À rendre le</th><th>Livres</th><th>Statut</th><th>Action</th></tr></thead>
                    <tbody><tr>
                        <td><?= $date($loan['borrowed_at']) ?></td>
                        <td><?= $date($loan['due_at']) ?></td>
                        <td><ul><?php foreach ($loan['lines'] as $line): ?><li><a href="/livres/<?= (int) $line['book_id'] ?>"><?= $e($line['title']) ?></a> — <?= $e($line['inventory_code']) ?><?= $line['returned_at'] ? ' (rendu le ' . $date($line['returned_at']) . ')' : '' ?></li><?php endforeach; ?></ul></td>
                        <td><span class="badge <?= $isOverdue ? 'late' : '' ?>"><?= $isOverdue ? 'En retard' : $e(ucfirst($loan['status'])) ?></span></td>
                        <td>
                            <?php if ($loan['status'] === 'ouvert' && (int) $loan['outstanding_count'] > 0): ?>
                                <form method="post" action="/mon-espace/emprunts/<?= (int) $loan['id'] ?>/retourner" onsubmit="return confirm('Confirmer le retour de tous les livres encore empruntés dans ce prêt ?')">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                    <button type="submit">Retourner</button>
                                </form>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr></tbody>
                </table>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>

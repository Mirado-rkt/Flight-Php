<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$date = static function ($value) use ($e): string {
    return $value ? $e(date('d/m/Y', strtotime($value))) : '—';
};
$isOverdue = $loan['status'] === 'ouvert' && $loan['due_at'] < date('Y-m-d');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Emprunt #<?= (int) $loan['id'] ?> — Bibliothèque</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:1000px;margin:2rem auto;padding:0 1rem}a{color:#075985}.back{display:inline-block;margin-bottom:1rem}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem;margin:1rem 0;overflow-x:auto}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:1rem}.label{color:#52616b;font-size:.9rem}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e5eaee}th{white-space:nowrap}.badge{display:inline-block;padding:.15rem .65rem;border-radius:99px;background:#dcfce7;color:#166534}.badge.late{background:#fee2e2;color:#991b1b}.note{white-space:pre-wrap}
    </style>
</head>
<body>
<main>
    <a class="back" href="/adherents/<?= (int) $loan['member_id'] ?>">← Retour à la fiche de l’adhérent</a>
    <h1>Détail de l’emprunt #<?= (int) $loan['id'] ?></h1>

    <?php if (!empty($success)): ?><p role="status"><?= $e($success) ?></p><?php endif; ?>
    <section class="card" aria-labelledby="loan-info">
        <h2 id="loan-info">Informations de l’emprunt</h2>
        <div class="grid">
            <div><div class="label">Adhérent</div><a href="/adherents/<?= (int) $loan['member_id'] ?>"><?= $e($loan['first_name'] . ' ' . $loan['last_name']) ?></a></div>
            <div><div class="label">E-mail</div><?= $loan['member_email'] ? $e($loan['member_email']) : '—' ?></div>
            <div><div class="label">Enregistré par</div><?= $e($loan['handled_by_name']) ?></div>
            <div><div class="label">Date d’emprunt</div><?= $date($loan['borrowed_at']) ?></div>
            <div><div class="label">Date de retour prévue</div><?= $date($loan['due_at']) ?></div>
            <div><div class="label">Statut</div><span class="badge <?= $isOverdue ? 'late' : '' ?>"><?= $isOverdue ? 'En retard' : $e(ucfirst($loan['status'])) ?></span></div>
            <div><div class="label">Exemplaires rendus</div><?= (int) $loan['returned_count'] ?> sur <?= (int) $loan['copy_count'] ?></div>
        </div>
        <?php if (!empty($loan['notes'])): ?><h3>Notes</h3><div class="note"><?= $e($loan['notes']) ?></div><?php endif; ?>
    </section>

    <section class="card" aria-labelledby="loan-lines">
        <h2 id="loan-lines">Exemplaires de cet emprunt</h2>
        <?php if ($loan['lines']): ?>
            <table>
                <thead><tr><th>Livre</th><th>Auteur</th><th>Code inventaire</th><th>Statut actuel</th><th>Rendu le</th><th>État au retour</th></tr></thead>
                <tbody>
                <?php foreach ($loan['lines'] as $line): ?>
                    <tr>
                        <td><a href="/livres/<?= (int) $line['book_id'] ?>"><?= $e($line['title']) ?></a></td>
                        <td><?= $e($line['author']) ?></td>
                        <td><?= $e($line['inventory_code']) ?></td>
                        <td><?= $e(ucfirst($line['copy_status'])) ?></td>
                        <td><?= $date($line['returned_at']) ?></td>
                        <td><?= $line['return_condition'] ? $e(ucfirst($line['return_condition'])) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?><p>Aucun exemplaire n’est associé à cet emprunt.</p><?php endif; ?>
    </section>
    <form method="post" action="/emprunts/<?= (int) $loan['id'] ?>/supprimer" onsubmit="return confirm('Supprimer cet emprunt et libérer ses exemplaires non rendus ?')">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button type="submit">Supprimer l’emprunt</button>
    </form>
</main>
</body>
</html>

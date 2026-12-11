<?php
$e = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); };
$sections = [
    'books' => ['Livres', $books, static function (array $row): string { return $row['title']; }],
    'categories' => ['Catégories', $categories, static function (array $row): string { return $row['name']; }],
    'members' => ['Clients', $members, static function (array $row): string { return $row['first_name'] . ' ' . $row['last_name']; }],
    'orders' => ['Commandes', $orders, static function (array $row): string { return 'Commande #' . $row['id']; }],
];
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Corbeille — Administration</title>
<style>body{font:16px/1.5 system-ui,sans-serif;background:#f3f6f8;color:#192b3a;margin:0}header{background:#153b50;color:#fff;padding:1rem max(1rem,calc((100% - 1000px)/2))}header a{color:#fff;margin-right:1rem}main{max-width:1000px;margin:2rem auto;padding:0 1rem}.section{background:#fff;border:1px solid #dce4e9;border-radius:10px;padding:1rem;margin:1rem 0}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:.65rem;border-bottom:1px solid #e7edf0}button{padding:.55rem .8rem;border:0;border-radius:5px;background:#9b1c1c;color:white;cursor:pointer}.success{color:#215c38}.error{color:#842d2d}</style></head>
<body><header><nav><a href="/books">Catalogue</a><a href="/utilisateurs">Utilisateurs</a><a href="/corbeille" aria-current="page">Corbeille</a></nav></header><main>
<h1>Corbeille</h1><p>Seul l’administrateur peut supprimer définitivement une archive. Les références encore utilisées bloquent la purge.</p>
<?php if (!empty($success)): ?><p class="success" role="status"><?= $e($success) ?></p><?php endif; ?>
<?php if (!empty($error)): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>
<?php foreach ($sections as $type => [$label, $rows, $nameOf]): ?>
<section class="section"><h2><?= $e($label) ?></h2>
<?php if ($rows === []): ?><p>Aucune archive.</p><?php else: ?><table><thead><tr><th>Élément</th><th>Archivé le</th><th>Action</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= $e($nameOf($row)) ?></td><td><?= $e($row['deleted_at']) ?></td><td><form method="post" action="/corbeille/<?= $e($type) ?>/<?= (int) $row['id'] ?>/purger" onsubmit="return confirm('Supprimer définitivement cet élément ? Cette action est irréversible.')"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button type="submit">Supprimer définitivement</button></form></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?></section>
<?php endforeach; ?>
</main><script src="/js/form-guard.js" defer></script></body></html>

<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Utilisateurs — Bibliothèque</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}header{background:#153b50;color:#fff;padding:1rem max(1rem,calc((100% - 1000px)/2))}header a{color:#fff;margin-right:1rem}main{max-width:1000px;margin:2rem auto;padding:0 1rem}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1rem;overflow-x:auto}.success{background:#e6f4ec;padding:.75rem;border-radius:7px}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e5eaee}form{display:inline-block;margin-right:.5rem}button{font:inherit;padding:.45rem .7rem;border:1px solid #b7c7d1;border-radius:6px;cursor:pointer;color:#153b50;background:#fff}.inactive{color:#9b1c1c}
    </style>
</head>
<body>
<header><nav><a href="/tableau-de-bord">Tableau de bord</a><a href="/books">Livres</a><a href="/utilisateurs" aria-current="page">Utilisateurs</a><a href="/corbeille">Corbeille</a><a href="/mon-profil">Mon profil</a></nav></header>
<main>
    <h1>Utilisateurs</h1>
    <?php if (!empty($success)): ?><p class="success" role="status"><?= $e($success) ?></p><?php endif; ?>
    <?php if ($users === []): ?>
        <p class="card">Aucun utilisateur enregistré.</p>
    <?php else: ?>
        <div class="card"><table>
            <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= $e($user['full_name']) ?></td>
                    <td><?= $e($user['email']) ?></td>
                    <td><?= $e(ucfirst($user['role'])) ?></td>
                    <td class="<?= (int) $user['is_active'] === 1 ? '' : 'inactive' ?>"><?= (int) $user['is_active'] === 1 ? 'Actif' : 'Inactif' ?></td>
                    <td>
                        <a href="/utilisateurs/<?= (int) $user['id'] ?>/modifier">Modifier</a>
                        <?php if ((int) ($_SESSION['user']['id'] ?? 0) !== (int) $user['id'] && (int) $user['is_active'] === 1): ?>
                            <form method="post" action="/utilisateurs/<?= (int) $user['id'] ?>/supprimer" onsubmit="return confirm('Désactiver ce compte utilisateur ?')">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                <button type="submit">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

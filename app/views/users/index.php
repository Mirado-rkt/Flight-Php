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
    <title>Utilisateurs — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'users'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <div class="page-header">
        <div>
            <h1>Utilisateurs</h1>
            <p class="page-subtitle">Gestion des comptes et des rôles d’accès.</p>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <?php if ($users === []): ?>
        <div class="empty-state"><p>Aucun utilisateur enregistré.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table table-responsive">
                <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td data-label="Nom"><strong><?= $e($user['full_name']) ?></strong></td>
                        <td data-label="E-mail"><?= $e($user['email']) ?></td>
                        <td data-label="Rôle"><span class="badge badge-info"><?= $e(ucfirst($user['role'])) ?></span></td>
                        <td data-label="Statut"><span class="badge <?= (int) $user['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $user['is_active'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                        <td data-label="Actions">
                            <div class="table-actions">
                                <a class="btn btn-secondary btn-sm" href="/utilisateurs/<?= (int) $user['id'] ?>/modifier">Modifier</a>
                                <?php if ((int) ($_SESSION['user']['id'] ?? 0) !== (int) $user['id'] && (int) $user['is_active'] === 1): ?>
                                    <form method="post" action="/utilisateurs/<?= (int) $user['id'] ?>/supprimer" onsubmit="return confirm('Désactiver ce compte utilisateur ?')">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

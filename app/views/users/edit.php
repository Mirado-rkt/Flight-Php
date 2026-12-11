<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$data = $data ?? [];
$errors = $errors ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier un utilisateur — Bibliothèque</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:700px;margin:2rem auto;padding:0 1rem}a{color:#075985}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem}.field{margin:1rem 0}label{display:block;font-weight:600;margin-bottom:.3rem}input,select,button{box-sizing:border-box;font:inherit;width:100%;padding:.65rem;border:1px solid #aebdc6;border-radius:6px}button{width:auto;background:#075985;color:white;border:0;cursor:pointer;margin-top:.5rem}.error{color:#a11616}.success{padding:.75rem;background:#e6f4ec;color:#215c38;border-radius:6px}.muted{color:#52616b;font-size:.92rem}.links{margin:1rem 0}
    </style>
</head>
<body>
<?php $activeNav = 'users'; require __DIR__ . '/../partials/navbar.php'; ?>
<main>
    <?php $breadcrumbs = [['label' => 'Utilisateurs', 'url' => '/utilisateurs'], ['label' => $user['full_name'] ?? 'Utilisateur'], ['label' => 'Modifier']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1>Modifier l’utilisateur</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form class="card" method="post" action="/utilisateurs/<?= (int) $user['id'] ?>">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="full_name">Nom complet *</label>
            <input id="full_name" name="full_name" required maxlength="150" value="<?= $e($data['full_name'] ?? '') ?>" aria-describedby="name-error">
            <?php if (isset($errors['full_name'])): ?><small class="error" id="name-error"><?= $e($errors['full_name']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="email">Adresse e-mail *</label>
            <input id="email" name="email" type="email" required maxlength="254" value="<?= $e($data['email'] ?? '') ?>" aria-describedby="email-error">
            <?php if (isset($errors['email'])): ?><small class="error" id="email-error"><?= $e($errors['email']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="role">Rôle *</label>
            <select id="role" name="role" required aria-describedby="role-error">
                <?php foreach (['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'] as $value => $label): ?>
                    <option value="<?= $e($value) ?>"<?= ($data['role'] ?? '') === $value ? ' selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['role'])): ?><small class="error" id="role-error"><?= $e($errors['role']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="is_active">Statut du compte *</label>
            <select id="is_active" name="is_active" required aria-describedby="active-error">
                <option value="1"<?= (int) ($data['is_active'] ?? 1) === 1 ? ' selected' : '' ?>>Actif</option>
                <option value="0"<?= (int) ($data['is_active'] ?? 1) === 0 ? ' selected' : '' ?>>Inactif</option>
            </select>
            <?php if (isset($errors['is_active'])): ?><small class="error" id="active-error"><?= $e($errors['is_active']) ?></small><?php endif; ?>
        </div>
        <fieldset class="field">
            <legend>Changer le mot de passe</legend>
            <p class="muted">Laissez ces champs vides pour conserver le mot de passe actuel.</p>
            <div class="field">
                <label for="password">Nouveau mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="new-password" aria-describedby="password-error">
                <?php if (isset($errors['password'])): ?><small class="error" id="password-error"><?= $e($errors['password']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" aria-describedby="password-confirmation-error">
                <?php if (isset($errors['password_confirmation'])): ?><small class="error" id="password-confirmation-error"><?= $e($errors['password_confirmation']) ?></small><?php endif; ?>
            </div>
        </fieldset>
        <button type="submit">Enregistrer les modifications</button>
    </form>
    <form method="post" action="/utilisateurs/<?= (int) $user['id'] ?>/supprimer" onsubmit="return confirm('Désactiver ce compte utilisateur ?')">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button type="submit">Supprimer le compte</button>
    </form>
</main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

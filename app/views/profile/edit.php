<?php
$e = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); };
$data = $data ?? [];
$errors = $errors ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon profil — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'profile'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main page-narrow">
    <?php $breadcrumbs = [['label' => 'Livres', 'url' => '/books'], ['label' => 'Mon profil']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1>Mon profil</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?php if (!empty($verificationLink)): ?>
        <p class="flash-msg flash-success" role="status">Envoi simulé. <a href="<?= htmlspecialchars($verificationLink, ENT_QUOTES, 'UTF-8') ?>">Confirmer la nouvelle adresse e-mail</a></p>
    <?php endif; ?>
    <form class="card" method="post" action="/mon-profil">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="full_name">Nom complet</label>
            <input id="full_name" name="full_name" required maxlength="150" value="<?= $e($data['full_name'] ?? '') ?>">
            <?php if (isset($errors['full_name'])): ?><small class="field-error"><?= $e($errors['full_name']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" required maxlength="254" value="<?= $e($data['email'] ?? '') ?>">
            <?php if (isset($errors['email'])): ?><small class="field-error"><?= $e($errors['email']) ?></small><?php endif; ?>
        </div>
        <p class="muted">Rôle du compte : <span class="badge badge-info"><?= $e($_SESSION['user']['role'] ?? '') ?></span> — il ne peut pas être modifié depuis cette page.</p>
        <fieldset class="field">
            <legend>Changer de mot de passe (facultatif)</legend>
            <div class="field">
                <label for="current_password">Mot de passe actuel</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                <?php if (isset($errors['current_password'])): ?><small class="field-error"><?= $e($errors['current_password']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="new_password">Nouveau mot de passe</label>
                <input id="new_password" name="new_password" type="password" minlength="8" maxlength="4096" autocomplete="new-password">
                <?php if (isset($errors['new_password'])): ?><small class="field-error"><?= $e($errors['new_password']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="4096" autocomplete="new-password">
                <?php if (isset($errors['password_confirmation'])): ?><small class="field-error"><?= $e($errors['password_confirmation']) ?></small><?php endif; ?>
            </div>
        </fieldset>
        <?php if (isset($errors['role'])): ?><p class="field-error" role="alert"><?= $e($errors['role']) ?></p><?php endif; ?>
        <div class="actions-row">
            <button type="submit" class="btn btn-primary">Enregistrer les changements</button>
            <a class="btn btn-secondary" href="/books">Retour</a>
        </div>
    </form>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

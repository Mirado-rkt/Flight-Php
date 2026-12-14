<?php $e = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}; $errors = $errors ?? []; $data = $data ?? []; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body class="auth-body">
<main class="auth-card">
    <div class="auth-brand">
        <svg class="brand-mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <path d="M5 7.5C5 6.12 6.12 5 7.5 5H15v20H7.5A2.5 2.5 0 0 0 5 27.5V7.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            <path d="M27 7.5C27 6.12 25.88 5 24.5 5H17v20h7.5a2.5 2.5 0 0 1 2.5 2.5V7.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            <path d="M20 5v8l2-1.5L24 13V5" fill="#0B6E75"/>
        </svg>
        <span>Librairie Ny Boky</span>
    </div>
    <h1>Créer un compte</h1>
    <p class="muted">Les nouveaux comptes reçoivent le rôle utilisateur et doivent confirmer leur adresse e-mail.</p>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form method="post" action="/inscription">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="full_name">Nom complet</label>
            <input id="full_name" name="full_name" autocomplete="name" maxlength="120" required value="<?= $e($data['full_name'] ?? '') ?>">
            <?php if (isset($errors['full_name'])): ?><small class="field-error" role="alert"><?= $e($errors['full_name']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="<?= $e($data['email'] ?? '') ?>">
            <?php if (isset($errors['email'])): ?><small class="field-error" role="alert"><?= $e($errors['email']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="password">Mot de passe (8 caractères minimum)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="4096" required>
            <?php if (isset($errors['password'])): ?><small class="field-error" role="alert"><?= $e($errors['password']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="4096" required>
            <?php if (isset($errors['password_confirmation'])): ?><small class="field-error" role="alert"><?= $e($errors['password_confirmation']) ?></small><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
    </form>
    <p class="muted" style="margin-top:1.25rem;margin-bottom:0;">
        Déjà inscrit ? <a href="/connexion">Se connecter</a>
    </p>
</main>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

<?php $e = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body class="auth-body">
<main class="auth-card">
    <h1>Mot de passe oublié</h1>
    <p class="muted">Saisissez l’adresse e-mail associée à votre compte.</p>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?php if (!empty($_SESSION['password_reset_demo_link'])): ?>
        <p class="alert alert-info">Envoi simulé. <a href="<?= $e($_SESSION['password_reset_demo_link']) ?>">Ouvrir le lien de réinitialisation</a></p>
        <?php unset($_SESSION['password_reset_demo_link']); ?>
    <?php endif; ?>
    <form method="post" action="/mot-de-passe-oublie">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Recevoir un lien</button>
    </form>
    <p class="muted"><a href="/connexion">Retour à la connexion</a></p>
</main>
</body>
</html>

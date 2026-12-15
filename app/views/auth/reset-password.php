<?php $e = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réinitialiser le mot de passe — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body class="auth-body">
<main class="auth-card">
    <h1>Nouveau mot de passe</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form method="post" action="/reinitialiser-mot-de-passe">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="token" value="<?= $e($token) ?>">
        <div class="field">
            <label for="password">Nouveau mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="4096" required>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="4096" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Modifier le mot de passe</button>
    </form>
</main>
</body>
</html>

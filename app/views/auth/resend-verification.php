<?php $e = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification de l’adresse e-mail — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body class="auth-body">
<main class="auth-card">
    <h1>Vérification de l’adresse e-mail</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?php if (!empty($_SESSION['email_verification_demo_link'])): ?>
        <p class="flash-msg flash-success" role="status">Envoi simulé. <a href="<?= $e($_SESSION['email_verification_demo_link']) ?>">Ouvrir le lien de vérification</a></p>
        <?php unset($_SESSION['email_verification_demo_link']); ?>
    <?php endif; ?>
    <p class="muted">Vous pouvez demander un nouveau lien de vérification.</p>
    <form method="post" action="/verification-email">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Renvoyer le lien</button>
    </form>
    <p class="muted"><a href="/connexion">Retour à la connexion</a></p>
</main>
</body>
</html>

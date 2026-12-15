<?php $e = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }; ?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Préférences — Librairie Ny Boky</title><link rel="stylesheet" href="/css/design-system.css"></head>
<body>
<?php $activeNav = 'preferences'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main page-narrow">
    <h1>Préférences de l’utilisateur</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form class="card" method="post" action="/mes-preferences">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="language">Langue de l’interface</label>
            <select id="language" name="language"><option value="fr"<?= $preferences['language'] === 'fr' ? ' selected' : '' ?>>Français</option><option value="en"<?= $preferences['language'] === 'en' ? ' selected' : '' ?>>English</option></select>
        </div>
        <fieldset class="field"><legend>Notifications</legend><label><input type="checkbox" name="notifications_enabled" value="1"<?= (int) $preferences['notifications_enabled'] === 1 ? ' checked' : '' ?>> Activer les notifications</label><p class="muted">Ce réglage mémorise votre préférence pour les notifications de l’application.</p></fieldset>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
    </form>
</main>
<script src="/js/nav.js" defer></script>
</body>
</html>

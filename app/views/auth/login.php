<?php $e = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — Librairie Ny Boky</title>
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
    <h1>Connexion</h1>
    <p class="muted">Accédez au catalogue des livres et au suivi de vos commandes.</p>
    <?php $success = $success ?? null; require __DIR__ . '/../partials/flash.php'; ?>
    <form method="post" action="/connexion">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="username" required value="<?= $e($_POST['email'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
    <p class="muted"><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
    <p class="muted"><a href="/verification-email">Renvoyer un lien de vérification</a></p>
    <?php if (!empty($demoEnabled)): ?>
        <section class="auth-quick">
            <h2>Connexion rapide (démo)</h2>
            <p class="muted">Comptes de démonstration : mot de passe <code>password</code>.</p>
            <div class="actions-row" style="flex-direction:column;align-items:stretch;">
                <?php foreach (['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'] as $role => $label): ?>
                    <form method="post" action="/connexion-rapide">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                        <input type="hidden" name="role" value="<?= $e($role) ?>">
                        <button type="submit" class="btn btn-secondary" style="width:100%;">Continuer comme <?= $e($label) ?></button>
                    </form>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <p class="muted" style="margin-top:1.25rem;margin-bottom:0;">
        Pas encore de compte ? <a href="/inscription">Créer un compte</a>
    </p>
</main>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

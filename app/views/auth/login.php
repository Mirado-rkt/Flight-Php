<?php $e = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — Bibliothèque</title>
    <style>
        body {
            font: 16px/1.5 system-ui, sans-serif;
            background: #f3f6f8;
            color: #192b3a;
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center
        }

        .card {
            box-sizing: border-box;
            background: white;
            padding: 2rem;
            border: 1px solid #dce4e9;
            border-radius: 14px;
            width: min(92%, 460px)
        }

        label {
            display: block;
            margin: .8rem 0 .25rem
        }

        input, button {
            box-sizing: border-box;
            width: 100%;
            font: inherit;
            padding: .7rem;
            border: 1px solid #b7c7d1;
            border-radius: 7px
        }

        button {
            margin-top: 1rem;
            background: #153b50;
            color: white;
            cursor: pointer
        }

        .error {
            background: #fee2e2;
            padding: .7rem;
            border-radius: 7px
        }

        .quick {
            border-top: 1px solid #dce4e9;
            margin-top: 1.5rem;
            padding-top: 1rem
        }

        a {
            color: #075985
        }</style>
</head>
<body>
<main class="card"><h1>Connexion</h1>
    <?php if (!empty($error)): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <form method="post" action="/connexion"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label for="email">Adresse e-mail</label><input id="email" name="email" type="email" autocomplete="username"
                                                        required value="<?= $e($_POST['email'] ?? '') ?>">
        <label for="password">Mot de passe</label><input id="password" name="password" type="password"
                                                         autocomplete="current-password" required>
        <button type="submit">Se connecter</button>
    </form>
    <?php if (!empty($demoEnabled)): ?>
        <section class="quick"><h2>Connexion rapide (démo)</h2><p>Comptes de démonstration : mot de passe
            <code>password</code>.</p>
        <?php foreach (['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'] as $role => $label): ?>
            <form method="post" action="/connexion-rapide"><input type="hidden" name="_csrf"
                                                                  value="<?= $e($csrf) ?>"><input type="hidden"
                                                                                                  name="role"
                                                                                                  value="<?= $e($role) ?>">
                <button type="submit">Continuer comme <?= $e($label) ?></button>
            </form>
        <?php endforeach; ?></section><?php endif; ?>
    <p>Pas encore de compte ? <a href="/inscription">Créer un compte</a></p></main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

<?php $e = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}; $errors = $errors ?? []; $data = $data ?? []; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription — Bibliothèque</title>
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

        a {
            color: #075985
        }</style>
</head>
<body>
<main class="card"><h1>Créer un compte</h1>
    <p>Les nouveaux comptes reçoivent le rôle utilisateur.</p>
    <?php if (!empty($error)): ?><p class="error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <form method="post" action="/inscription"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label for="full_name">Nom complet</label><input id="full_name" name="full_name" autocomplete="name"
                                                         maxlength="120" required value="<?= $e($data['full_name'] ?? '') ?>">
        <?php if (isset($errors['full_name'])): ?><small class="error" role="alert"><?= $e($errors['full_name']) ?></small><?php endif; ?>
        <label for="email">Adresse e-mail</label><input id="email" name="email" type="email" autocomplete="email"
                                                        maxlength="254" required value="<?= $e($data['email'] ?? '') ?>">
        <?php if (isset($errors['email'])): ?><small class="error" role="alert"><?= $e($errors['email']) ?></small><?php endif; ?>
        <label for="password">Mot de passe (8 caractères minimum)</label><input id="password" name="password"
                                                                                type="password"
                                                                                autocomplete="new-password"
                                                                                minlength="8" maxlength="4096" required>
        <?php if (isset($errors['password'])): ?><small class="error" role="alert"><?= $e($errors['password']) ?></small><?php endif; ?>
        <label for="password_confirmation">Confirmer le mot de passe</label><input id="password_confirmation"
                                                                                   name="password_confirmation"
                                                                                   type="password"
                                                                                   autocomplete="new-password"
                                                                                   minlength="8" maxlength="4096" required>
        <?php if (isset($errors['password_confirmation'])): ?><small class="error" role="alert"><?= $e($errors['password_confirmation']) ?></small><?php endif; ?>
        <button type="submit">Créer mon compte</button>
    </form>
    <p>Déjà inscrit ? <a href="/connexion">Se connecter</a></p></main>
    <script src="/js/form-guard.js" defer></script>
</body>
</html>

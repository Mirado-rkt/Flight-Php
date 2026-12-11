<?php
$e = static function ($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); };
$data = $data ?? [];
$errors = $errors ?? [];
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mon profil — Bibliothèque</title>
<style>body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}header{background:#153b50;color:#fff;padding:1rem max(1rem,calc((100% - 800px)/2))}header a{color:#fff;margin-right:1rem}main{max-width:800px;margin:2rem auto;padding:0 1rem}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem;margin:1rem 0}.field{margin:1rem 0}label{display:block;font-weight:600;margin-bottom:.3rem}input,button{box-sizing:border-box;font:inherit;padding:.65rem;border:1px solid #aebdc6;border-radius:6px}input{width:100%}button{background:#075985;color:#fff;border:0;cursor:pointer}.error{display:block;color:#a11616}.success{padding:.75rem;background:#e6f4ec;color:#215c38;border-radius:6px}.muted{color:#52616b}</style></head>
<body>
<?php $activeNav = 'profile'; require __DIR__ . '/../partials/navbar.php'; ?>
<main>
<?php $breadcrumbs = [['label' => 'Livres', 'url' => '/books'], ['label' => 'Mon profil']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
<h1>Mon profil</h1>
<?php require __DIR__ . '/../partials/flash.php'; ?>
<form class="card" method="post" action="/mon-profil">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <div class="field"><label for="full_name">Nom complet</label><input id="full_name" name="full_name" required maxlength="150" value="<?= $e($data['full_name'] ?? '') ?>"><?php if (isset($errors['full_name'])): ?><small class="error"><?= $e($errors['full_name']) ?></small><?php endif; ?></div>
    <div class="field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" required maxlength="254" value="<?= $e($data['email'] ?? '') ?>"><?php if (isset($errors['email'])): ?><small class="error"><?= $e($errors['email']) ?></small><?php endif; ?></div>
    <p class="muted">Rôle du compte : <?= $e($_SESSION['user']['role'] ?? '') ?>. Il ne peut pas être modifié depuis cette page.</p>
    <fieldset class="field"><legend>Changer de mot de passe (facultatif)</legend>
        <div class="field"><label for="current_password">Mot de passe actuel</label><input id="current_password" name="current_password" type="password" autocomplete="current-password"><?php if (isset($errors['current_password'])): ?><small class="error"><?= $e($errors['current_password']) ?></small><?php endif; ?></div>
        <div class="field"><label for="new_password">Nouveau mot de passe</label><input id="new_password" name="new_password" type="password" minlength="8" maxlength="4096" autocomplete="new-password"><?php if (isset($errors['new_password'])): ?><small class="error"><?= $e($errors['new_password']) ?></small><?php endif; ?></div>
        <div class="field"><label for="password_confirmation">Confirmer le nouveau mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="4096" autocomplete="new-password"><?php if (isset($errors['password_confirmation'])): ?><small class="error"><?= $e($errors['password_confirmation']) ?></small><?php endif; ?></div>
    </fieldset>
    <?php if (isset($errors['role'])): ?><p class="error" role="alert"><?= $e($errors['role']) ?></p><?php endif; ?>
    <button type="submit">Enregistrer les changements</button>
</form></main><script src="/js/form-guard.js" defer></script></body></html>

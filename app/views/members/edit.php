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
    <title>Modifier un client — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'members'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main page-narrow">
    <?php $breadcrumbs = [['label' => 'Clients', 'url' => '/members'], ['label' => $member['first_name'] . ' ' . $member['last_name'], 'url' => '/adherents/' . (int) $member['id']], ['label' => 'Modifier']]; require __DIR__ . '/../partials/breadcrumb.php'; ?>
    <h1>Modifier le client</h1>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <form class="card" method="post" action="/adherents/<?= (int) $member['id'] ?>">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <?php foreach (['first_name' => ['Prénom', 'text', 100], 'last_name' => ['Nom', 'text', 100], 'email' => ['Adresse e-mail', 'email', 254], 'phone' => ['Téléphone', 'tel', 30]] as $name => $field): ?>
            <div class="field">
                <label for="<?= $e($name) ?>"><?= $e($field[0]) ?><?= in_array($name, ['first_name', 'last_name'], true) ? ' *' : '' ?></label>
                <input id="<?= $e($name) ?>" name="<?= $e($name) ?>" type="<?= $e($field[1]) ?>" maxlength="<?= (int) $field[2] ?>" <?= in_array($name, ['first_name', 'last_name'], true) ? 'required' : '' ?> value="<?= $e($data[$name] ?? '') ?>">
                <?php if (isset($errors[$name])): ?><small class="field-error"><?= $e($errors[$name]) ?></small><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="field">
            <label for="address">Adresse</label>
            <textarea id="address" name="address" maxlength="500"><?= $e($data['address'] ?? '') ?></textarea>
            <?php if (isset($errors['address'])): ?><small class="field-error"><?= $e($errors['address']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="registered_on">Date d’inscription *</label>
            <input id="registered_on" name="registered_on" type="date" required value="<?= $e($data['registered_on'] ?? '') ?>">
            <?php if (isset($errors['registered_on'])): ?><small class="field-error"><?= $e($errors['registered_on']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="is_active">Statut *</label>
            <select id="is_active" name="is_active" required>
                <option value="1"<?= (string) ($data['is_active'] ?? '') === '1' ? ' selected' : '' ?>>Actif</option>
                <option value="0"<?= (string) ($data['is_active'] ?? '') === '0' ? ' selected' : '' ?>>Inactif</option>
            </select>
            <?php if (isset($errors['is_active'])): ?><small class="field-error"><?= $e($errors['is_active']) ?></small><?php endif; ?>
        </div>
        <div class="actions-row">
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            <a class="btn btn-secondary" href="/adherents/<?= (int) $member['id'] ?>">Annuler</a>
        </div>
    </form>
</main>
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

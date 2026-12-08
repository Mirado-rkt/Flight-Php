<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$data = $data ?? [];
$errors = $errors ?? [];
$selectedCopies = $data['copy_ids'] ?? [];
$borrowedAt = $data['borrowed_at'] ?? date('Y-m-d');
$dueAt = $data['due_at'] ?? date('Y-m-d', strtotime('+14 days'));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer un emprunt — Bibliothèque</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0}main{max-width:760px;margin:2rem auto;padding:0 1rem}a{color:#075985}.card{background:#fff;border:1px solid #dbe3e8;border-radius:12px;padding:1.25rem}.field{margin:1rem 0}label{display:block;font-weight:600;margin-bottom:.3rem}select,input,textarea,button{box-sizing:border-box;font:inherit;width:100%;padding:.65rem;border:1px solid #aebdc6;border-radius:6px}textarea{min-height:90px}button{width:auto;background:#075985;color:white;border:0;cursor:pointer;margin-top:.5rem}.error{color:#a11616}.success{padding:.75rem;background:#e6f4ec;color:#215c38;border-radius:6px}.links{display:flex;gap:1rem;flex-wrap:wrap;margin:1rem 0}.copies{max-height:300px;overflow:auto;border:1px solid #dbe3e8;border-radius:6px;padding:.5rem}.copy-option{display:flex;align-items:center;gap:.6rem;padding:.35rem}.copy-option input{width:auto}
    </style>
</head>
<body>
<main>
    <nav class="links" aria-label="Navigation">
        <a href="/books">Catalogue</a><a href="/livres/nouveau">Créer un livre</a><a href="/categories/nouvelle">Créer une catégorie</a>
    </nav>
    <h1>Créer un emprunt</h1>
    <?php if ($success): ?><p class="success" role="status"><?= $e($success) ?></p><?php endif; ?>
    <form class="card" method="post" action="/emprunts">
        <div class="field">
            <label for="member_id">Adhérent *</label>
            <select id="member_id" name="member_id" required aria-describedby="member-error">
                <option value="">Choisir un adhérent</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?= (int) $member['id'] ?>"<?= (string) ($data['member_id'] ?? '') === (string) $member['id'] ? ' selected' : '' ?>><?= $e($member['first_name'] . ' ' . $member['last_name']) ?><?= $member['email'] ? ' — ' . $e($member['email']) : '' ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['member_id'])): ?><small class="error" id="member-error"><?= $e($errors['member_id']) ?></small><?php endif; ?>
            <?php if ($members === []): ?><small>Aucun adhérent actif n’est disponible.</small><?php endif; ?>
        </div>
        <div class="field">
            <label for="handled_by_user_id">Agent en charge *</label>
            <select id="handled_by_user_id" name="handled_by_user_id" required aria-describedby="user-error">
                <option value="">Choisir un agent</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= (int) $user['id'] ?>"<?= (string) ($data['handled_by_user_id'] ?? '') === (string) $user['id'] ? ' selected' : '' ?>><?= $e($user['full_name']) ?> — <?= $e($user['role']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['handled_by_user_id'])): ?><small class="error" id="user-error"><?= $e($errors['handled_by_user_id']) ?></small><?php endif; ?>
            <?php if ($users === []): ?><small>Aucun utilisateur actif n’est disponible. L’inscription des utilisateurs sera ajoutée plus tard.</small><?php endif; ?>
        </div>
        <div class="field">
            <label for="borrowed_at">Date d’emprunt *</label>
            <input id="borrowed_at" name="borrowed_at" type="date" required value="<?= $e($borrowedAt) ?>" aria-describedby="borrowed-error">
            <?php if (isset($errors['borrowed_at'])): ?><small class="error" id="borrowed-error"><?= $e($errors['borrowed_at']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="due_at">Date de retour prévue *</label>
            <input id="due_at" name="due_at" type="date" required value="<?= $e($dueAt) ?>" aria-describedby="due-error">
            <?php if (isset($errors['due_at'])): ?><small class="error" id="due-error"><?= $e($errors['due_at']) ?></small><?php endif; ?>
        </div>
        <fieldset class="field">
            <legend>Exemplaires disponibles *</legend>
            <?php if ($copies === []): ?><p>Aucun exemplaire n’est actuellement disponible.</p><?php else: ?>
                <div class="copies">
                    <?php foreach ($copies as $copy): ?>
                        <label class="copy-option">
                            <input type="checkbox" name="copy_ids[]" value="<?= (int) $copy['id'] ?>"<?= in_array((int) $copy['id'], $selectedCopies, true) ? ' checked' : '' ?>>
                            <span><?= $e($copy['title']) ?> — <?= $e($copy['author']) ?> (<?= $e($copy['inventory_code']) ?>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (isset($errors['copy_ids'])): ?><small class="error" id="copies-error"><?= $e($errors['copy_ids']) ?></small><?php endif; ?>
        </fieldset>
        <div class="field">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" maxlength="1000" aria-describedby="notes-error"><?= $e($data['notes'] ?? '') ?></textarea>
            <?php if (isset($errors['notes'])): ?><small class="error" id="notes-error"><?= $e($errors['notes']) ?></small><?php endif; ?>
        </div>
        <button type="submit">Enregistrer l’emprunt</button>
    </form>
</main>
</body>
</html>

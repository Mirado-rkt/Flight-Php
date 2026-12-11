<?php $e = static function ($v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8'); }; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page introuvable — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body class="auth-body">
<main class="auth-card">
    <p class="badge badge-info" style="margin-bottom:.75rem;">Erreur 404</p>
    <h1>Page introuvable</h1>
    <p class="muted"><?= $e($message ?? 'La ressource demandée est introuvable ou a été archivée.') ?></p>
    <div class="actions-row" style="margin-top:1.25rem;">
        <a class="btn btn-primary" href="/books">← Retour au catalogue</a>
    </div>
</main>
</body>
</html>

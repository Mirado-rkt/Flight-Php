<?php
$e = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$message = $message ?? 'La page demandée est introuvable.';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 — Page introuvable</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;color:#17212b;background:#f4f7f9;margin:0;min-height:100vh;display:grid;place-items:center}.card{box-sizing:border-box;width:min(92%,560px);padding:2rem;background:#fff;border:1px solid #dbe3e8;border-radius:14px;text-align:center}h1{font-size:3rem;margin:0;color:#075985}p{color:#52616b}a{display:inline-block;margin-top:1rem;padding:.65rem 1rem;background:#075985;color:#fff;text-decoration:none;border-radius:8px}a:hover{background:#0c4a6e}
    </style>
</head>
<body>
<main class="card">
    <h1>404</h1>
    <h2>Page introuvable</h2>
    <p><?= $e($message) ?></p>
    <a href="/">Retour à l’accueil</a>
</main>
</body>
</html>

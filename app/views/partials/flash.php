<?php
$flEsc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$flashSuccess = $success ?? null;
$flashError = $error ?? null;
?>
<?php if (!empty($flashSuccess)): ?>
    <p class="flash-msg flash-success" role="status"><span aria-hidden="true">✓</span><span><strong>Succès :</strong> <?= $flEsc($flashSuccess) ?></span></p>
<?php endif; ?>
<?php if (!empty($flashError)): ?>
    <p class="flash-msg flash-error" role="alert"><span aria-hidden="true">⚠</span><span><strong>Erreur :</strong> <?= $flEsc($flashError) ?></span></p>
<?php endif; ?>
<?php if (!empty($_SESSION['email_verification_demo_link'])): ?>
    <p class="flash-msg" role="status" style="background:var(--color-info-bg);color:var(--color-info-fg);border-color:var(--color-info-border);">
        <span aria-hidden="true">✉</span>
        <span><strong>Envoi simulé :</strong> <a href="<?= $flEsc($_SESSION['email_verification_demo_link']) ?>">Cliquer ici pour vérifier l’adresse e-mail</a></span>
    </p>
<?php endif; ?>

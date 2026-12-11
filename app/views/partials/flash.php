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

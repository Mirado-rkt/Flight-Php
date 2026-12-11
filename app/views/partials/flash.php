<?php
$flEsc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$flashSuccess = $success ?? null;
$flashError = $error ?? null;
if (!empty($flashSuccess) || !empty($flashError)): ?>
<style>
    .flash-msg { display: flex; align-items: center; gap: .55rem; padding: .75rem 1rem; border-radius: .5rem; margin: .75rem 0; font-weight: 500; border-left: 4px solid; }
    .flash-success { background: #e6f4ec; color: #1b4d30; border-color: #215c38; }
    .flash-error { background: #fee2e2; color: #7f1d1d; border-color: #a11616; }
</style>
<?php if (!empty($flashSuccess)): ?>
    <p class="flash-msg flash-success" role="status"><span aria-hidden="true">✓</span><span><strong>Succès :</strong> <?= $flEsc($flashSuccess) ?></span></p>
<?php endif; ?>
<?php if (!empty($flashError)): ?>
    <p class="flash-msg flash-error" role="alert"><span aria-hidden="true">⚠</span><span><strong>Erreur :</strong> <?= $flEsc($flashError) ?></span></p>
<?php endif; ?>
<?php endif; ?>

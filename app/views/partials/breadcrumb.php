<?php
$bcEsc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$breadcrumbs = $breadcrumbs ?? [];
if ($breadcrumbs !== []): ?>
<nav aria-label="Fil d’Ariane">
    <ol class="breadcrumb">
        <?php foreach ($breadcrumbs as $index => $item): ?>
            <li>
                <?php if (!empty($item['url']) && $index < count($breadcrumbs) - 1): ?>
                    <a href="<?= $bcEsc($item['url']) ?>"><?= $bcEsc($item['label']) ?></a>
                <?php else: ?>
                    <span aria-current="page"><?= $bcEsc($item['label']) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<?php endif; ?>

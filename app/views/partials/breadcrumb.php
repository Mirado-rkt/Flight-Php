<?php
$bcEsc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$breadcrumbs = $breadcrumbs ?? [];
if ($breadcrumbs !== []): ?>
<style>
    .breadcrumb { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin: 0 0 1rem; padding: 0; list-style: none; font-size: .92rem; color: #52616b; }
    .breadcrumb a { color: #075985; text-decoration: none; }
    .breadcrumb a:hover { text-decoration: underline; }
    .breadcrumb li + li::before { content: "›"; margin-right: .4rem; color: #7b8c98; }
</style>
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

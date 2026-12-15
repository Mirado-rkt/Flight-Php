<?php
$navEsc = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$navUser = $_SESSION['user'] ?? [];
$navRole = (string) ($navUser['role'] ?? '');
$navStaff = in_array($navRole, ['gestionnaire', 'administrateur'], true);
$navAdmin = $navRole === 'administrateur';
$navActive = $activeNav ?? '';
$navItem = static function (string $href, string $label, string $key) use ($navActive, $navEsc): string {
    $current = $navActive === $key ? ' aria-current="page" class="nav-active"' : '';
    return '<a href="' . $navEsc($href) . '"' . $current . '>' . $navEsc($label) . '</a>';
};
?>
<header class="app-header">
    <nav class="app-nav-wrap" aria-label="Navigation principale">
        <a class="brand-lockup" href="/books">
            <svg class="brand-mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M5 7.5C5 6.12 6.12 5 7.5 5H15v20H7.5A2.5 2.5 0 0 0 5 27.5V7.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                <path d="M27 7.5C27 6.12 25.88 5 24.5 5H17v20h7.5a2.5 2.5 0 0 1 2.5 2.5V7.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                <path d="M20 5v8l2-1.5L24 13V5" fill="#0B6E75"/>
            </svg>
            <span>Librairie Ny Boky</span>
        </a>
        <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="main-nav-collapse">
            <span aria-hidden="true">☰</span> Menu
        </button>
        <div id="main-nav-collapse" class="app-nav-collapse" data-nav-collapse>
            <div class="app-nav-links">
                <?php if ($navAdmin): ?><?= $navItem('/tableau-de-bord', \app\services\Translations::text('Tableau de bord'), 'dashboard') ?><?php endif; ?>
                <?= $navItem('/books', \app\services\Translations::text('Livres'), 'books') ?>
                <?= $navItem('/categories', \app\services\Translations::text('Catégories'), 'categories') ?>
                <?= $navItem('/commandes', \app\services\Translations::text($navStaff ? 'Commandes' : 'Mes commandes'), 'orders') ?>
                <?php if ($navRole === 'utilisateur'): ?>
                    <?= $navItem('/panier', \app\services\Translations::text('Mon panier'), 'cart') ?>
                <?php endif; ?>
                <?php if ($navStaff): ?>
                    <?= $navItem('/members', \app\services\Translations::text('Clients'), 'members') ?>
                    <?= $navItem('/livres/nouveau', '+ Livre', 'books-create') ?>
                    <?= $navItem('/categories/nouvelle', '+ Catégorie', 'categories-create') ?>
                    <?= $navItem('/adherents/nouveau', '+ Client', 'members-create') ?>
                <?php endif; ?>
                <?php if ($navAdmin): ?>
                    <?= $navItem('/utilisateurs', 'Utilisateurs', 'users') ?>
                    <?= $navItem('/corbeille', 'Corbeille', 'trash') ?>
                    <?= $navItem('/admin/journal', 'Journal', 'audit') ?>
                <?php endif; ?>
                <?= $navItem('/mes-preferences', \app\services\Translations::text('Préférences'), 'preferences') ?>
                <?= $navItem('/mon-profil', \app\services\Translations::text('Mon profil'), 'profile') ?>
            </div>
            <?php if ($navUser !== []): ?>
                <div class="app-nav-user">
                    <span><?= $navEsc($navUser['full_name'] ?? '') ?> (<?= $navEsc($navRole) ?>)</span>
                    <form class="app-nav-logout" method="post" action="/deconnexion">
                        <input type="hidden" name="_csrf" value="<?= $navEsc(\app\services\CsrfService::token()) ?>">
                        <button type="submit"><?= $navEsc(\app\services\Translations::text('Déconnexion')) ?></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </nav>
</header>

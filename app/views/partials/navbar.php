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
<style>
    .app-header { background: #153b50; color: #fff; padding: .85rem max(1rem, calc((100% - 1100px) / 2)); }
    .app-nav { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; }
    .app-nav-links { display: flex; align-items: center; gap: .35rem; flex-wrap: wrap; }
    .app-nav-links a { color: #e2eef4; text-decoration: none; padding: .35rem .65rem; border-radius: .4rem; font-size: .95rem; }
    .app-nav-links a:hover { background: rgba(255,255,255,.12); color: #fff; }
    .app-nav-links a.nav-active { background: #fff; color: #153b50; font-weight: 600; }
    .app-nav-user { display: flex; align-items: center; gap: .65rem; flex-wrap: wrap; font-size: .9rem; color: #d6e6ef; }
    .app-nav-logout { display: inline-flex; margin: 0; }
    .app-nav-logout button { font: inherit; padding: .35rem .7rem; border: 1px solid rgba(255,255,255,.45); border-radius: .4rem; background: transparent; color: #fff; cursor: pointer; width: auto; margin: 0; }
    .app-nav-logout button:hover { background: rgba(255,255,255,.14); }
</style>
<header class="app-header">
    <nav class="app-nav" aria-label="Navigation principale">
        <div class="app-nav-links">
            <?php if ($navAdmin): ?><?= $navItem('/tableau-de-bord', 'Tableau de bord', 'dashboard') ?><?php endif; ?>
            <?= $navItem('/books', 'Livres', 'books') ?>
            <?= $navItem('/categories', 'Catégories', 'categories') ?>
            <?= $navItem('/commandes', $navStaff ? 'Commandes' : 'Mes commandes', 'orders') ?>
            <?php if ($navRole === 'utilisateur'): ?>
                <?= $navItem('/commandes/nouvelle', '+ Commander', 'orders-create') ?>
            <?php endif; ?>
            <?php if ($navStaff): ?>
                <?= $navItem('/members', 'Clients', 'members') ?>
                <?= $navItem('/livres/nouveau', '+ Livre', 'books-create') ?>
                <?= $navItem('/categories/nouvelle', '+ Catégorie', 'categories-create') ?>
                <?= $navItem('/adherents/nouveau', '+ Client', 'members-create') ?>
            <?php endif; ?>
            <?php if ($navAdmin): ?>
                <?= $navItem('/utilisateurs', 'Utilisateurs', 'users') ?>
                <?= $navItem('/corbeille', 'Corbeille', 'trash') ?>
            <?php endif; ?>
            <?= $navItem('/mon-profil', 'Mon profil', 'profile') ?>
        </div>
        <?php if ($navUser !== []): ?>
            <div class="app-nav-user">
                <span><?= $navEsc($navUser['full_name'] ?? '') ?> (<?= $navEsc($navRole) ?>)</span>
                <form class="app-nav-logout" method="post" action="/deconnexion">
                    <input type="hidden" name="_csrf" value="<?= $navEsc(\app\services\CsrfService::token()) ?>">
                    <button type="submit">Déconnexion</button>
                </form>
            </div>
        <?php endif; ?>
    </nav>
</header>

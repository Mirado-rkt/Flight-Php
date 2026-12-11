<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$canManage = in_array($_SESSION['user']['role'] ?? '', ['gestionnaire', 'administrateur'], true);
$buildUrl = static function (array $overrides = []) use ($search, $categoryId, $sort, $dir, $page): string {
    $params = array_merge([
        'q' => $search,
        'category_id' => $categoryId ? (string) $categoryId : '',
        'sort' => $sort,
        'dir' => $dir,
        'page' => $page,
    ], $overrides);
    $params = array_filter($params, static function ($v): bool {
        return $v !== '' && $v !== null;
    });
    return '/books?' . http_build_query($params);
};
$sortLink = static function (string $col, string $label) use ($sort, $dir, $buildUrl, $escape): string {
    $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $col ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
    $url = $buildUrl(['sort' => $col, 'dir' => $nextDir, 'page' => 1]);
    return '<a href="' . $escape($url) . '">' . $escape($label . $arrow) . '</a>';
};
$hasFilters = $search !== '' || $categoryId !== null;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Livres — Librairie</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; color: #192b3a; background: #f3f6f8; }
        body { margin: 0; }
        header { background: #153b50; color: white; padding: 1rem max(1rem, calc((100% - 1100px) / 2)); }
        header a { color: white; margin-right: 1rem; text-decoration: none; }
        main { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        h1 { margin-bottom: .4rem; }
        .toolbar, .pagination { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin: 1.25rem 0; }
        form.filter-form { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
        input, select, button, .pagination a, .reset-link { font: inherit; padding: .55rem .75rem; border: 1px solid #b7c7d1; border-radius: .45rem; }
        button, .pagination a, .reset-link { background: white; color: #153b50; cursor: pointer; text-decoration: none; }
        .table-wrap { overflow-x: auto; background: white; border: 1px solid #dce4e9; border-radius: .65rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: .85rem 1rem; border-bottom: 1px solid #e7edf0; }
        th { background: #edf3f6; }
        th a { color: inherit; text-decoration: none; }
        .empty { background: white; border-radius: .65rem; padding: 1.5rem; }
        .muted { color: #536977; }
        @media (max-width: 600px) { main { margin-top: 1rem; } th, td { padding: .65rem; } }
    </style>
</head>
<body>
<header>
    <nav aria-label="Navigation principale">
        <a href="/books" aria-current="page">Livres</a>
        <a href="/categories">Catégories</a>
        <a href="/commandes">Commandes</a>
        <?php if (!$canManage): ?><a href="/commandes/nouvelle">+ Commander</a><?php endif; ?>
        <?php if ($canManage): ?>
            <a href="/members">Clients</a>
            <a href="/livres/nouveau">+ Livre</a>
            <a href="/categories/nouvelle">+ Catégorie</a>
        <?php endif; ?>
        <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?><a href="/utilisateurs">Utilisateurs</a><?php endif; ?>
        <span><?= $escape($_SESSION['user']['full_name'] ?? '') ?> (<?= $escape($_SESSION['user']['role'] ?? '') ?>)</span>
        <form method="post" action="/deconnexion" style="display:inline-flex"><input type="hidden" name="_csrf" value="<?= $escape(\app\services\CsrfService::token()) ?>"><button type="submit">Déconnexion</button></form>
    </nav>
</header>
<main>
    <h1>Livres</h1>
    <?php if (!empty($success)): ?><p role="status"><?= $escape($success) ?></p><?php endif; ?>
    <p class="muted">Catalogue des livres disponibles à la commande.</p>

    <div class="toolbar">
        <form id="books-filter-form" class="filter-form" method="get" action="/books" role="search">
            <input type="hidden" name="sort" value="<?= $escape($sort) ?>">
            <input type="hidden" name="dir" value="<?= $escape($dir) ?>">
            <label for="q">Rechercher</label>
            <input id="q" name="q" type="search" value="<?= $escape($search) ?>" placeholder="Titre, auteur ou ISBN">
            <label for="category_id">Catégorie</label>
            <select id="category_id" name="category_id">
                <option value="">Toutes</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"<?= (string) $categoryId === (string) $cat['id'] ? ' selected' : '' ?>><?= $escape($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Chercher</button>
            <?php if ($hasFilters): ?><a class="reset-link" href="/books">Réinitialiser</a><?php endif; ?>
        </form>
        <span class="muted"><?= (int) $total ?> livre(s)</span>
    </div>

    <?php if ($items === []): ?>
        <p class="empty">Aucun livre ne correspond à votre recherche ou aux filtres sélectionnés.<?php if ($hasFilters): ?> <a href="/books">Réinitialiser les filtres</a>.<?php endif; ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col"><?= $sortLink('title', 'Titre') ?></th>
                        <th scope="col"><?= $sortLink('author', 'Auteur') ?></th>
                        <th scope="col"><?= $sortLink('category', 'Catégorie') ?></th>
                        <th scope="col"><?= $sortLink('price', 'Prix') ?></th>
                        <?php if ($canManage): ?><th scope="col"><?= $sortLink('stock', 'Stock') ?></th><?php endif; ?>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $book): ?>
                        <tr>
                            <td><a href="/livres/<?= (int) $book['id'] ?>"><?= $escape($book['title']) ?></a></td>
                            <td><?= $escape($book['author']) ?></td>
                            <td><?= $escape($book['category_name']) ?></td>
                            <td><?= number_format((float) $book['price'], 0, ',', ' ') ?> Ar</td>
                            <?php if ($canManage): ?><td><?= (int) $book['stock'] ?></td><?php endif; ?>
                            <td><?php if ($canManage): ?>
                                <a href="/livres/<?= (int) $book['id'] ?>/modifier">Modifier</a>
                                <form method="post" action="/livres/<?= (int) $book['id'] ?>/supprimer" style="display:inline-flex" onsubmit="return confirm('Archiver ce livre ?')">
                                    <input type="hidden" name="_csrf" value="<?= $escape(\app\services\CsrfService::token()) ?>">
                                    <button type="submit">Supprimer</button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="/livres/<?= (int) $book['id'] ?>/ajouter-commande" style="display:inline-flex">
                                    <input type="hidden" name="_csrf" value="<?= $escape(\app\services\CsrfService::token()) ?>">
                                    <button type="submit">Ajouter à la commande</button>
                                </form>
                            <?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <nav class="pagination" aria-label="Pagination des livres">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
        <span>
            <?php if ($page > 1): ?><a href="<?= $escape($buildUrl(['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $escape($buildUrl(['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
        </span>
    </nav>
</main>
<script>
(function () {
    var form = document.getElementById('books-filter-form');
    var input = document.getElementById('q');
    var category = document.getElementById('category_id');
    var timer = null;
    if (!form || !input) return;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { form.submit(); }, 350);
    });
    if (category) {
        category.addEventListener('change', function () { form.submit(); });
    }
})();
</script>
</body>
</html>

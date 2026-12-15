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
        'stock_max' => $stockMax ?? null,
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
    <title>Livres — Librairie Ny Boky</title>
    <link rel="stylesheet" href="/css/design-system.css">
</head>
<body>
<?php $activeNav = 'books'; require __DIR__ . '/../partials/navbar.php'; ?>
<main class="page-main">
    <div class="page-header">
        <div>
            <h1>Livres</h1>
            <p class="page-subtitle">Catalogue des livres disponibles à la commande.</p>
        </div>
        <div class="actions-row" style="margin:0;">
            <?php if (!$canManage): ?>
                <a class="btn btn-primary" href="/panier">Mon panier</a>
            <?php else: ?>
                <a class="btn btn-primary" href="/livres/nouveau">+ Nouveau livre</a>
            <?php endif; ?>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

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
            <button type="submit" class="btn btn-secondary btn-sm">Chercher</button>
            <?php if ($hasFilters): ?><a class="btn btn-secondary btn-sm" href="/books">Réinitialiser</a><?php endif; ?>
        </form>
        <span class="muted"><strong class="num"><?= (int) $total ?></strong> livre(s)</span>
    </div>

    <?php if ($items === []): ?>
        <div class="empty-state">
            <p><strong>Aucun livre trouvé.</strong> Aucun livre ne correspond à votre recherche ou aux filtres sélectionnés.</p>
            <?php if ($hasFilters): ?><a class="btn btn-secondary btn-sm" href="/books">Réinitialiser les filtres</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table table-responsive">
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
                            <td data-label="Titre"><a href="/livres/<?= (int) $book['id'] ?>"><strong><?= $escape($book['title']) ?></strong></a></td>
                            <td data-label="Auteur"><?= $escape($book['author']) ?></td>
                            <td data-label="Catégorie"><?= $escape($book['category_name']) ?></td>
                            <td data-label="Prix" class="num"><?= number_format((float) $book['price'], 0, ',', ' ') ?> Ar</td>
                            <?php if ($canManage): ?><td data-label="Stock" class="num"><?= (int) $book['stock'] ?></td><?php endif; ?>
                            <td data-label="Actions">
                                <div class="table-actions">
                                    <?php if ($canManage): ?>
                                        <a class="btn btn-secondary btn-sm" href="/livres/<?= (int) $book['id'] ?>/modifier">Modifier</a>
                                        <form method="post" action="/livres/<?= (int) $book['id'] ?>/supprimer" onsubmit="return confirm('Archiver ce livre ?')">
                                            <input type="hidden" name="_csrf" value="<?= $escape(\app\services\CsrfService::token()) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="/livres/<?= (int) $book['id'] ?>/ajouter-commande">
                                            <input type="hidden" name="_csrf" value="<?= $escape(\app\services\CsrfService::token()) ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-primary btn-sm">Ajouter au panier</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <nav class="pagination" aria-label="Pagination des livres">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
        <div class="pagination-links">
            <?php if ($page > 1): ?><a href="<?= $escape($buildUrl(['page' => $page - 1])) ?>">← Précédent</a><?php endif; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $escape($buildUrl(['page' => $page + 1])) ?>">Suivant →</a><?php endif; ?>
        </div>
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
<script src="/js/nav.js" defer></script>
<script src="/js/form-guard.js" defer></script>
</body>
</html>

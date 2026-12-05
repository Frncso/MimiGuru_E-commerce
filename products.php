<?php
// /products, the shop. filters come from the url so the page can be shared/bookmarked
require __DIR__ . '/includes/bootstrap.php';

$filters = [
    'q'           => trim((string) ($_GET['q'] ?? '')),
    'category_id' => int_param('category_id'),
    'sort'        => (string) ($_GET['sort'] ?? 'newest'),
];

render('products/index', [
    'title'      => 'Products · MimiGuru Crafts',
    'description' => 'Shop handmade crochet from MimiGuru Crafts: plushies, bags, hats, keychains and flowers. Pick up or have it delivered.',
    'products'   => products_list($filters),
    'categories' => categories_all(),
    'filters'    => $filters,
]);

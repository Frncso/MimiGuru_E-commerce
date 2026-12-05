<?php
// /products/{id}
require __DIR__ . '/includes/bootstrap.php';

$id = int_param('id');
$product = $id ? products_find($id) : null;
if (!$product) {
    abort(404, "That product isn't available anymore.");
}

render('products/show', [
    'title'   => $product['name'] . ' · MimiGuru Crafts',
    // shows under the link on google and facebook
    'description' => trim((string) $product['description']) !== ''
        ? mb_strimwidth(trim((string) $product['description']), 0, 160, '...')
        : 'Handmade ' . $product['name'] . ' from MimiGuru Crafts, ' . money($product['price']) . '.',
    'product' => $product,
]);

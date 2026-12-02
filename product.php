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
    'product' => $product,
]);

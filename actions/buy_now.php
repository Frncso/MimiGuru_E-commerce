<?php
// buy now skips the cart: remember the 1 item, then go to checkout
require __DIR__ . '/../includes/bootstrap.php';

verify_csrf();
$productId = int_param('product_id', 'POST');
$product = $productId ? products_find($productId) : null;
if (!$product || (int) $product['stock'] < 1) {
    flash('error', 'Sorry, that item is sold out right now.');
    redirect_back('products');
}

$_SESSION['buy_now'] = [
    'product_id' => $productId,
    'qty'        => min(int_param('qty', 'POST') ?? 1, (int) $product['stock']),
    'buyer_note' => mb_substr(input('buyer_note'), 0, 255),
];
redirect('checkout?mode=buy_now');

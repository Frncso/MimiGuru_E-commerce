<?php
// add to cart (product card, product page, pop-up)
require __DIR__ . '/../includes/bootstrap.php';

verify_csrf();
$productId = int_param('product_id', 'POST');
$qty = int_param('qty', 'POST') ?? 1;
$note = mb_substr(input('buyer_note'), 0, 255);
$product = $productId ? products_find($productId) : null;

if (!$product || (int) $product['stock'] < 1) {
    flash('error', 'Sorry, that item is sold out right now.');
    redirect_back('products');
}

$user = current_user();
if ($user) {
    $inCart = cart_add((int) $user['id'], $productId, $qty, $note);
} else {
    guest_cart_add($productId, $qty, $note);
    $inCart = min($_SESSION['cart'][$productId]['qty'], (int) $product['stock']);
    $_SESSION['cart'][$productId]['qty'] = $inCart;
}

flash('success', $product['name'] . ' is in your cart (' . $inCart . ').');
redirect_back('cart');

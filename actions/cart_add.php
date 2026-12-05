<?php
// add to cart (product card, product page, pop-up)
// app.js asks for json so the page doesn't reload: {ok, message, in_cart, cart_count}
require __DIR__ . '/../includes/bootstrap.php';

verify_csrf();
$productId = int_param('product_id', 'POST');
$qty = int_param('qty', 'POST') ?? 1;
$note = mb_substr(input('buyer_note'), 0, 255);
$product = $productId ? products_find($productId) : null;

if (!$product || (int) $product['stock'] < 1) {
    if (wants_json()) {
        json_response(['ok' => false, 'error' => 'Sorry, that item is sold out right now.'], 409);
    }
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

$message = $product['name'] . ' is in your cart (' . $inCart . ').';
if (wants_json()) {
    json_response(['ok' => true, 'message' => $message, 'in_cart' => $inCart, 'cart_count' => cart_badge_count($user)]);
}
flash('success', $message);
redirect_back('cart');

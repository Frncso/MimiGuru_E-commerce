<?php
require __DIR__ . '/../includes/bootstrap.php';

verify_csrf();
$productId = int_param('product_id', 'POST');
if ($productId) {
    $user = current_user();
    $user ? cart_remove((int) $user['id'], $productId) : guest_cart_remove($productId);
    flash('success', 'Removed from your cart.');
}
redirect('cart');

<?php
// /cart. guests use the session cart, logged in users the cart_items table
require __DIR__ . '/includes/bootstrap.php';

$user = current_user();

if ($user) {
    $items = cart_items((int) $user['id']);
} else {
    // build the same line shape as v_cart_lines from the session cart
    $guest = guest_cart();
    $products = products_find_many(array_keys($guest));
    $items = [];
    foreach ($guest as $productId => $line) {
        $p = $products[$productId] ?? null;
        if (!$p) {
            continue;
        }
        $items[] = [
            'product_id' => (int) $productId,
            'name'       => $p['name'],
            'image_url'  => $p['image_url'],
            'unit_price' => $p['price'],
            'qty'        => (int) $line['qty'],
            'line_total' => number_format((float) $p['price'] * (int) $line['qty'], 2, '.', ''),
            'buyer_note' => (string) ($line['note'] ?? ''),
            'stock'      => (int) $p['stock'],
            'is_active'  => (bool) $p['is_active'],
        ];
    }
}

render('cart', [
    'title'   => 'Cart · MimiGuru Crafts',
    'items'   => $items,
    'total'   => number_format(array_sum(array_map(fn ($i) => (float) $i['line_total'], $items)), 2, '.', ''),
    'isGuest' => $user === null,
]);

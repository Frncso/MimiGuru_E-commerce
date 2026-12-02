<?php
// cart qty +/- (app.js sends this as fetch and wants json back)
require __DIR__ . '/../includes/bootstrap.php';

verify_csrf();
$productId = int_param('product_id', 'POST');
$qty = max(0, (int) input('qty', '1'));
if (!$productId) {
    abort(404);
}

$user = current_user();
if ($user) {
    try {
        $qty = cart_set_qty((int) $user['id'], $productId, $qty);
    } catch (PDOException $e) {
        // ex. it was removed in another tab. app.js reloads the page on ok:false
        $message = db_user_error($e);
        if ($message === null) {
            throw $e;
        }
        if (wants_json()) {
            json_response(['ok' => false, 'error' => $message]);
        }
        flash('error', $message);
        redirect('cart');
    }
    $lines = cart_items((int) $user['id']);
} else {
    $product = products_find($productId);
    $qty = $product ? min($qty, (int) $product['stock']) : 0;
    guest_cart_set_qty($productId, $qty);
    $products = products_find_many(array_keys(guest_cart()));
    $lines = [];
    foreach (guest_cart() as $id => $line) {
        if (isset($products[$id])) {
            $lines[] = ['product_id' => $id, 'qty' => $line['qty'], 'line_total' => (float) $products[$id]['price'] * $line['qty']];
        }
    }
}

$mine = array_values(array_filter($lines, fn ($l) => (int) $l['product_id'] === $productId))[0] ?? null;

if (wants_json()) {
    json_response([
        'ok'         => $mine !== null,
        'qty'        => $qty,
        'line_total' => money($mine['line_total'] ?? 0),
        'total'      => money(array_sum(array_map(fn ($l) => (float) $l['line_total'], $lines))),
        'cart_count' => array_sum(array_column($lines, 'qty')),
    ]);
}
redirect('cart');

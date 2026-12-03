<?php
// mark an order paid / unpaid after the owner checks their e-wallet. fields: order_id, paid (1/0), back
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();
verify_csrf();

$back = input('back');
$back = str_starts_with($back, 'admin/orders') ? $back : 'admin/orders';
$orderId = int_param('order_id', 'POST');
$paid = input('paid') === '1';

if (!$orderId || !order_set_payment($orderId, $paid)) {
    abort(404, "We couldn't find that order.");
}

flash('success', 'Order ' . order_code($orderId) . ' marked ' . ($paid ? 'paid.' : 'unpaid.'));
redirect($back . (str_contains($back, '?') ? '&' : '?') . 'open=' . $orderId . '#order-' . $orderId);

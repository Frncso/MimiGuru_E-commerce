<?php
// owner checked their e-wallet: mark an order paid, unpaid again, or refunded. fields: order_id, from, to, back
// the allowed moves are PAYMENT_FLOW in includes/states.php
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();
verify_csrf();

$back = input('back');
$back = str_starts_with($back, 'admin/orders') ? $back : 'admin/orders';
$orderId = int_param('order_id', 'POST');
$to = input('to');
$order = $orderId ? order_find($orderId) : null;
$jump = (str_contains($back, '?') ? '&' : '?') . 'open=' . $orderId . '#order-' . $orderId;

if (!$order) {
    abort(404, "We couldn't find that order.");
}
// the page was old: another tab already changed it
if (input('from') !== '' && input('from') !== $order['payment_status']) {
    flash('error', 'This payment changed while you were looking. It is ' . strtolower(order_payment_label($order, 'admin')) . ' now.');
    redirect($back . $jump);
}
if (!in_array($to, order_payment_moves($order), true)) {
    flash('error', "That payment change isn't allowed for this order.");
    redirect($back . $jump);
}

$saved = order_set_payment($orderId, $order['payment_status'], $to);
flash($saved ? 'success' : 'error', $saved
    ? 'Order ' . order_code($orderId) . ' marked ' . $to . '.'
    : 'Someone changed this payment first. Take a look again.');
redirect($back . $jump);

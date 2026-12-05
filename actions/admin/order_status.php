<?php
// "Save status" on /admin/orders. fields: order_id, from, to, back
require __DIR__ . '/../../includes/bootstrap.php';

$admin = require_admin();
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
if ($to === '') {
    flash('info', 'Pick a new status first.');
    redirect($back . $jump);
}
// the page was old: someone (the buyer, or another tab) changed it already
if (input('from') !== '' && input('from') !== $order['status']) {
    flash('error', 'This order changed while you were looking. It is ' . strtolower(order_status_label($order['status'])) . ' now.');
    redirect($back . $jump);
}
if (!order_can_transition($order, $to, 'admin')) {
    flash('error', "Can't move this order from " . order_status_label($order['status']) . ' to ' . order_status_label($to) . '.');
    redirect($back . $jump);
}

try {
    $saved = order_set_status($orderId, $order['status'], $to, (int) $admin['id'], 'admin');
} catch (PDOException $e) {
    $message = db_user_error($e);
    if ($message === null) {
        throw $e;
    }
    flash('error', $message);
    redirect($back . $jump);
}

flash($saved ? 'success' : 'error', $saved
    ? 'Order ' . order_code($orderId) . ' is now ' . strtolower(order_status_label($to)) . '.'
    : 'Someone changed this order first. Take a look at its new status.');
redirect($back . $jump);

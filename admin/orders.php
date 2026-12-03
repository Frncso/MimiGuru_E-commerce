<?php
// /admin/orders (Admin/2.png): filter pills, click a row to see items + update status
// ?status=pending etc, ?payment=unpaid, ?open=42 opens that order's details
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

$status = $_GET['status'] ?? null;
if ($status !== null && !isset(ORDER_STATUSES[$status])) {
    $status = null;
}
$payment = ($_GET['payment'] ?? '') === 'unpaid' ? 'unpaid' : null;

$orders = orders_admin_list($status, 200, $payment);
foreach ($orders as &$order) {
    $order['actions'] = order_next_statuses($order, 'admin');
}
unset($order);

render('admin/orders', [
    'title'         => 'Orders · MimiGuru Admin',
    'orders'        => $orders,
    'statusFilter'  => $status,
    'paymentFilter' => $payment,
    'openId'        => int_param('open'),
    'counts'        => order_status_counts(),
    'unpaidCount'   => (int) (dashboard_stats()['unpaid_count'] ?? 0),
], 'admin/layout');

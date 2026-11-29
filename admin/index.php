<?php
// admin dashboard
// TODO(BE): dashboard_stats(), orders_admin_list($status), and order_next_statuses($order, 'admin') per order for the buttons
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

$status = $_GET['status'] ?? null;
if ($status !== null && !isset(ORDER_STATUSES[$status])) {
    $status = null;
}

render('admin/dashboard', [
    'title'        => 'Dashboard · MimiGuru Admin',
    'admin'        => $admin,
    'stats'        => null,
    'orders'       => [],
    'statusFilter' => $status,
], 'admin/layout');

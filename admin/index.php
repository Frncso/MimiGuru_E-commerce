<?php
/**
 * /admin/  Dashboard.  Controller: back-end.  View: views/admin/dashboard.php (front-end).
 * TODO(back-end): load dashboard_stats(), orders_admin_list($status) and, per order,
 *                 order_next_statuses($order, 'admin') for the buttons.
 */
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

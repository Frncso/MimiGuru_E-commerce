<?php
// admin dashboard (Admin/1.png): 4 cards, status overview, recent orders, this month's sales by week
// the full orders list with status updates is on /admin/orders
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

render('admin/dashboard', [
    'title'        => 'Dashboard · MimiGuru Admin',
    'admin'        => $admin,
    'stats'        => dashboard_stats(),
    'statusCounts' => order_status_counts(),
    'orders'       => orders_admin_list(null, 5),
    'weeks'        => sales_by_week_this_month(),
], 'admin/layout');

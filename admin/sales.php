<?php
// /admin/sales (Admin/5.png): completed sales per day for the last 30 days
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$days = sales_last_30_days();

render('admin/sales', [
    'title'       => 'Sales Report · MimiGuru Admin',
    'days'        => $days,
    'totalEarned' => array_sum(array_map(fn ($d) => (float) $d['total'], $days)),
    'orderCount'  => array_sum(array_map(fn ($d) => (int) $d['order_count'], $days)),
    'topProducts' => top_products_30_days(5),
], 'admin/layout');

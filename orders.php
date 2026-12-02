<?php
// /orders, order tracking for the logged in buyer
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

$orders = array_map(
    fn ($o) => $o + ['actions' => order_next_statuses($o, 'customer')],
    orders_for_user((int) $user['id'])
);

render('orders/index', [
    'title'       => 'My Orders · MimiGuru Crafts',
    'orders'      => $orders,
    'facebookUrl' => config('SOCIALS')['Facebook'],
]);

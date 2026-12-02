<?php
// buyer cancels their own order (only while it's pending)
require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
verify_csrf();
order_customer_move($user, int_param('order_id', 'POST'), 'cancelled', 'Your order was cancelled.');

<?php
// buyer confirms they got it (out for delivery or ready for pickup -> completed)
require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
verify_csrf();
order_customer_move($user, int_param('order_id', 'POST'), 'completed', 'Thanks for confirming! Your order is complete.');

<?php
// Restore an archived product (shows it in the shop again), field: id
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();
verify_csrf();

$id = int_param('id', 'POST');
$product = $id ? products_find($id, true) : null;
if (!$product) {
    abort(404, "That product doesn't exist anymore.");
}

product_set_active($id, true);
flash('success', $product['name'] . ' is back in the shop.');
redirect('admin/inventory');

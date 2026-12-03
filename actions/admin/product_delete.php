<?php
// Delete on /admin/inventory. products in old orders get archived instead (rule 7), field: id
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();
verify_csrf();

$id = int_param('id', 'POST');
$product = $id ? products_find($id, true) : null;
if (!$product) {
    abort(404, "That product doesn't exist anymore.");
}

if (product_has_orders($id)) {
    product_set_active($id, false);
    flash('success', $product['name'] . " is in old orders, so it was archived instead. It's hidden from the shop and you can restore it anytime.");
} else {
    product_delete($id);
    flash('success', $product['name'] . ' deleted.');
}
redirect('admin/inventory');

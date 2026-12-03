<?php
// Deactivate / Activate on /admin/customers, field: id. current_user() logs deactivated people out on their next page
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();
verify_csrf();

$id = int_param('id', 'POST');
$customer = $id ? users_find($id) : null;
if (!$customer || $customer['role'] !== 'customer') {
    abort(404, "We couldn't find that customer.");
}

$active = !$customer['is_active'];
customer_set_active($id, $active);
flash('success', '@' . $customer['username'] . ($active ? "'s account is active again." : ' was deactivated.'));
redirect('admin/customers');

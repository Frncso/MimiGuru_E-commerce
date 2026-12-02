<?php
require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
verify_csrf();

$id = int_param('id', 'POST');
if ($id && address_find($id, (int) $user['id'])) {
    address_delete($id, (int) $user['id']);
    flash('success', 'Address deleted.');
}
redirect('profile?tab=address');

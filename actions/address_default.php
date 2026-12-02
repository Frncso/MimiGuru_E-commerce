<?php
// "Set Default" button on an address card
require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
verify_csrf();

$id = int_param('id', 'POST');
$address = $id ? address_find($id, (int) $user['id']) : null;
if ($address) {
    address_save((int) $user['id'], ['is_default' => true] + $address, $id);
    flash('success', 'Default address changed.');
}
redirect('profile?tab=address');

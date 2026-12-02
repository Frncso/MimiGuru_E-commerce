<?php
// "Delete" on the edit profile form. we turn the account off instead of erasing it,
// because old orders still point to it (the shop can turn it back on from admin > customers)
require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
verify_csrf();
if (is_admin($user)) {
    flash('error', "The shop owner's account can't be deleted.");
    redirect('profile');
}

customer_set_active((int) $user['id'], false);
logout_user();
flash('success', 'Your account is deleted. Thanks for shopping with MimiGuru Crafts.');
redirect('');

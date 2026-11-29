<?php
// logout is POST only (with csrf) so a random link can't log you out
require __DIR__ . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('');
}
verify_csrf();
logout_user();
flash('success', 'You have been logged out.');
redirect('');

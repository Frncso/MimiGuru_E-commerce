<?php
/** POST /logout  — a POST with CSRF, so another site can't log people out with a link. */
require __DIR__ . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('');
}
verify_csrf();
logout_user();
flash('success', 'You have been logged out.');
redirect('');

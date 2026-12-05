<?php
// /login
// use this file as the example for other pages:
// bootstrap -> guard -> handle POST (validate, save, flash, redirect) -> render
require __DIR__ . '/includes/bootstrap.php';

redirect_if_logged_in();

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
$errors = [];
$old = [];

if (is_post()) {
    verify_csrf();
    $old = ['username' => input('username')];

    $errors = validate($_POST, [
        'username' => 'required|max:30',
        'password' => 'required|max:200',
    ]);

    $ip = client_ip();
    if (!$errors && login_is_locked(input('username'), $ip)) {
        $errors['form'] = 'Too many wrong tries. Please wait ' . LOGIN_LOCK_MINUTES . ' minutes and try again.';
    }

    if (!$errors) {
        $user = users_find_by_username(input('username'));
        // same message for wrong username and wrong password so people can't guess usernames
        if (!$user || !password_verify((string) $_POST['password'], $user['password_hash'])) {
            login_record_failure(input('username'), $ip);
            $errors['form'] = 'Username or password is incorrect.';
        } elseif (!$user['is_active']) {
            $errors['form'] = 'This account has been deactivated. Contact MimiGuru Crafts for help.';
        } else {
            login_clear_failures(input('username'), $ip);
            login_user($user);
            if (!is_admin($user) && guest_cart()) {
                cart_merge_guest_into((int) $user['id']);
            }
            flash('success', 'Welcome back, ' . $user['first_name'] . '!');
            redirect(is_admin($user) ? 'admin/' : $next);
        }
    }
}

render('auth/login', [
    'title'  => 'Log in · MimiGuru Crafts',
    'errors' => $errors,
    'old'    => $old,
    'next'   => $next,
]);

<?php
/**
 * /login  — reference page for the controller pattern:
 *   1. bootstrap   2. guard   3. handle POST (validate → act → flash → redirect)   4. render the view
 * Controller: back-end.  View: views/auth/login.php (front-end).
 */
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

    if (!$errors) {
        $user = users_find_by_username(input('username'));
        // Same message for "no such user" and "wrong password": don't reveal which usernames exist.
        if (!$user || !password_verify((string) $_POST['password'], $user['password_hash'])) {
            $errors['form'] = 'Username or password is incorrect.';
        } elseif (!$user['is_active']) {
            $errors['form'] = 'This account has been deactivated. Contact MimiGuru Crafts for help.';
        } else {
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

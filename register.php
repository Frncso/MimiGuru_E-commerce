<?php
/** /register  — Controller: back-end.  View: views/auth/register.php (front-end). */
require __DIR__ . '/includes/bootstrap.php';

redirect_if_logged_in();

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
$errors = [];
$old = [];

if (is_post()) {
    verify_csrf();
    $fields = ['username', 'first_name', 'last_name', 'email', 'contact_number'];
    foreach ($fields as $field) {
        $old[$field] = input($field);
    }

    $errors = validate($_POST, [
        'username'         => 'required|min:3|max:30|username',
        'first_name'       => 'required|max:50',
        'last_name'        => 'required|max:50',
        'email'            => 'required|email|max:120',
        'contact_number'   => 'required|ph_mobile',
        'password'         => 'required|min:8|max:72',
        'password_confirm' => 'required|same:password',
    ], [
        'password_confirm' => 'Password confirmation',
        'contact_number'   => 'Contact number',
    ]);

    if (!isset($errors['username']) && users_username_taken($old['username'])) {
        $errors['username'] = 'That username is taken. Try another one.';
    }
    if (!isset($errors['email']) && users_email_taken($old['email'])) {
        $errors['email'] = 'An account with this email already exists. Log in instead.';
    }

    if (!$errors) {
        $userId = users_create($old + ['password_hash' => password_hash((string) $_POST['password'], PASSWORD_DEFAULT)]);
        login_user(['id' => $userId]);
        if (guest_cart()) {
            cart_merge_guest_into($userId);
        }
        flash('success', 'Your account is ready. Welcome to MimiGuru Crafts!');
        redirect($next);
    }
}

render('auth/register', [
    'title'  => 'Create an account · MimiGuru Crafts',
    'errors' => $errors,
    'old'    => $old,
    'next'   => $next,
]);

<?php
// /profile, tabs: ?tab=info (default), address, payment, password. ?tab=info&edit=1 shows the form
// profile and password forms post back here, addresses go to actions/address_*.php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$tabs = ['info', 'address', 'payment', 'password'];
$tab = in_array($_GET['tab'] ?? '', $tabs, true) ? $_GET['tab'] : 'info';
$editing = $tab === 'info' && !empty($_GET['edit']);
$errors = [];
$old = [];

if (is_post()) {
    verify_csrf();
    $op = input('op');

    if ($op === 'profile') {
        $tab = 'info';
        $editing = true;
        foreach (['first_name', 'last_name', 'email', 'contact_number'] as $field) {
            $old[$field] = input($field);
        }
        $errors = validate($_POST, [
            'first_name'     => 'required|max:50',
            'last_name'      => 'required|max:50',
            'email'          => 'required|email|max:120',
            'contact_number' => 'required|ph_mobile',
        ], ['contact_number' => 'Contact number']);
        if (!isset($errors['email']) && users_email_taken($old['email'], (int) $user['id'])) {
            $errors['email'] = 'Another account already uses this email.';
        }
        if (!$errors) {
            users_update_profile((int) $user['id'], $old);
            flash('success', 'Your details are saved.');
            redirect('profile');
        }
    } elseif ($op === 'password') {
        $tab = 'password';
        $errors = validate($_POST, [
            'current_password' => 'required|max:200',
            'password'         => 'required|min:8|max:72',
            'password_confirm' => 'required|same:password',
        ], ['current_password' => 'Current password', 'password' => 'New password', 'password_confirm' => 'Password confirmation']);
        if (!isset($errors['current_password']) && !password_verify((string) $_POST['current_password'], $user['password_hash'])) {
            $errors['current_password'] = "That's not your current password.";
        }
        if (!$errors) {
            users_update_password((int) $user['id'], password_hash((string) $_POST['password'], PASSWORD_DEFAULT));
            flash('success', 'Your password is changed. Use the new one next time you log in.');
            redirect('profile?tab=password');
        }
    }
}

render('profile', [
    'title'     => 'Profile · MimiGuru Crafts',
    'user'      => $user,
    'addresses' => addresses_for_user((int) $user['id']),
    'tab'       => $tab,
    'editing'   => $editing,
    'errors'    => $errors,
    'old'       => $old,
]);

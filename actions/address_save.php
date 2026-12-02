<?php
// add or edit an address (the pop-up on the profile Address tab)
require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
verify_csrf();

$id = int_param('id', 'POST');
$data = [];
foreach (['label', 'recipient_name', 'phone', 'street', 'barangay', 'city', 'province', 'postal_code'] as $field) {
    $data[$field] = input($field);
}
$data['is_default'] = !empty($_POST['is_default']);

$errors = validate($data, [
    'recipient_name' => 'required|max:100',
    'phone'          => 'required|ph_mobile',
    'street'         => 'required|max:150',
    'barangay'       => 'required|max:80',
    'city'           => 'required|max:80',
    'province'       => 'required|max:80',
    'postal_code'    => 'max:4',
    'label'          => 'max:30',
], ['recipient_name' => 'Full name', 'street' => 'House no. and street', 'postal_code' => 'ZIP code']);
if (!isset($errors['postal_code']) && $data['postal_code'] !== '' && !preg_match('/^\d{4}$/', $data['postal_code'])) {
    $errors['postal_code'] = 'ZIP code should be 4 numbers.';
}

if ($errors) {
    flash('error', reset($errors));
    redirect('profile?tab=address');
}

try {
    address_save((int) $user['id'], $data, $id);
} catch (PDOException $e) {
    $message = db_user_error($e);
    if ($message === null) {
        throw $e;
    }
    flash('error', $message);
    redirect('profile?tab=address');
}

flash('success', $id ? 'Address updated.' : 'Address added.');
redirect('profile?tab=address');

<?php
// /checkout (User/checkout*.png)
// ?mode=buy_now = the 1 item from actions/buy_now.php, otherwise the whole cart
// ?placed=ID = the "Order placed!" card after a successful order
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];

// ---- after placing: the confirmation card ----
if ($placedId = int_param('placed')) {
    $order = order_find_for_user($placedId, $userId);
    if (!$order) {
        redirect('orders');
    }
    render('checkout_done', ['title' => 'Order placed · MimiGuru Crafts', 'order' => $order, 'paymentQr' => ['url' => store_qr_url(), 'fixed_amount' => false]]);
    exit;
}

$mode = (($_GET['mode'] ?? $_POST['mode'] ?? '') === 'buy_now' && !empty($_SESSION['buy_now'])) ? 'buy_now' : 'cart';

// ---- the items being bought ----
if ($mode === 'buy_now') {
    $line = $_SESSION['buy_now'];
    $product = products_find((int) $line['product_id']);
    if (!$product || (int) $product['stock'] < 1) {
        unset($_SESSION['buy_now']);
        flash('error', 'Sorry, that item is sold out right now.');
        redirect('products');
    }
    // the qty box on this page can change it
    if (is_post() && int_param('qty', 'POST')) {
        $line['qty'] = int_param('qty', 'POST');
    }
    $qty = max(1, min((int) $line['qty'], (int) $product['stock']));
    $_SESSION['buy_now']['qty'] = $qty;
    $items = [[
        'product_id' => (int) $product['id'],
        'name'       => $product['name'],
        'image_url'  => $product['image_url'],
        'unit_price' => $product['price'],
        'qty'        => $qty,
        'line_total' => number_format((float) $product['price'] * $qty, 2, '.', ''),
        'buyer_note' => (string) $line['buyer_note'],
        'stock'      => (int) $product['stock'],
        'is_active'  => true,
    ]];
} else {
    $items = cart_items($userId);
}
if (!$items) {
    flash('info', 'Your cart is empty. Add something first.');
    redirect('cart');
}
$total = number_format(array_sum(array_map(fn ($i) => (float) $i['line_total'], $items)), 2, '.', '');
$addresses = addresses_for_user($userId);

$defaultAddress = $addresses[0]['id'] ?? 'new';
$old = [
    'fulfillment'    => 'delivery',
    'payment_method' => 'ewallet',
    'address_id'     => (string) $defaultAddress,
    'payment_ref'    => '',
    'delivery_notes' => '',
    'new_address'    => ['recipient_name' => trim($user['first_name'] . ' ' . $user['last_name']), 'phone' => $user['contact_number'],
                         'street' => '', 'barangay' => '', 'city' => '', 'province' => '', 'postal_code' => ''],
    'save_address'   => true,
];
$errors = [];

// ---- place the order ----
if (is_post()) {
    verify_csrf();

    $old['fulfillment'] = input('fulfillment');
    $old['payment_method'] = input('payment_method');
    $old['address_id'] = input('address_id');
    $old['payment_ref'] = input('payment_ref');
    $old['delivery_notes'] = mb_substr(input('delivery_notes'), 0, 255);
    $old['save_address'] = !empty($_POST['save_address']);
    foreach (array_keys($old['new_address']) as $field) {
        $old['new_address'][$field] = trim((string) ($_POST['new_address'][$field] ?? ''));
    }

    $errors = validate($old, [
        'fulfillment'    => 'required|in:pickup,delivery',
        'payment_method' => 'required|in:ewallet,cash_pickup',
        'payment_ref'    => 'max:50',
    ], ['fulfillment' => 'pickup or delivery', 'payment_method' => 'payment method']);

    // rule 3: cash only for pickup (PAYMENT_ONLY_FOR in includes/states.php), e-wallet needs the reference number
    if (!isset($errors['payment_method']) && !isset($errors['fulfillment']) && !payment_method_allowed($old['payment_method'], $old['fulfillment'])) {
        $errors['payment_method'] = 'Cash on Pickup is only for pickup orders. Pay by e-wallet for delivery.';
    }
    if ($old['payment_method'] === 'ewallet' && !isset($errors['payment_ref'])) {
        if ($old['payment_ref'] === '') {
            $errors['payment_ref'] = 'Type the reference number from your e-wallet receipt after you pay.';
        } elseif (!preg_match('/^[A-Za-z0-9 -]{4,50}$/', $old['payment_ref'])) {
            $errors['payment_ref'] = 'The reference number should only have letters and numbers.';
        }
    }

    // where it goes + who receives it
    $recipient = trim($user['first_name'] . ' ' . $user['last_name']);
    $phone = (string) $user['contact_number'];
    $addressText = '';
    if ($old['fulfillment'] === 'delivery') {
        if ($old['address_id'] === 'new' || !$addresses) {
            $new = $old['new_address'];
            $addressErrors = validate($new, [
                'recipient_name' => 'required|max:100',
                'phone'          => 'required|ph_mobile',
                'street'         => 'required|max:150',
                'barangay'       => 'required|max:80',
                'city'           => 'required|max:80',
                'province'       => 'required|max:80',
                'postal_code'    => 'max:4',
            ], ['recipient_name' => 'Full name', 'phone' => 'Contact number', 'street' => 'House no. and street', 'postal_code' => 'ZIP code']);
            if (!isset($addressErrors['postal_code']) && $new['postal_code'] !== '' && !preg_match('/^\d{4}$/', $new['postal_code'])) {
                $addressErrors['postal_code'] = 'ZIP code should be 4 numbers.';
            }
            foreach ($addressErrors as $field => $message) {
                $errors['new_address.' . $field] = $message;
            }
            $recipient = $new['recipient_name'];
            $phone = $new['phone'];
            $addressText = address_to_text($new);
        } else {
            $address = ctype_digit($old['address_id']) ? address_find((int) $old['address_id'], $userId) : null;   // rule 6
            if (!$address) {
                $errors['address_id'] = 'Pick one of your addresses or enter a new one.';
            } else {
                $recipient = $address['recipient_name'];
                $phone = $address['phone'];
                $addressText = address_to_text($address);
            }
        }
    }

    // stock problems found before ordering (the database checks again when saving)
    foreach ($items as $item) {
        if (!$item['is_active'] || (int) $item['stock'] < 1) {
            $errors['items'] = $item['name'] . ' is no longer available. Remove it to continue.';
        } elseif ((int) $item['stock'] < (int) $item['qty']) {
            $errors['items'] = 'Only ' . (int) $item['stock'] . ' left of ' . $item['name'] . '. Lower the quantity to continue.';
        }
    }

    if (!$errors) {
        try {
            $orderId = order_place($userId, [
                'fulfillment'    => $old['fulfillment'],
                'payment_method' => $old['payment_method'],
                'payment_ref'    => $old['payment_method'] === 'ewallet' ? $old['payment_ref'] : '',
                'recipient_name' => $recipient,
                'phone'          => $phone,
                'address_text'   => $addressText,
                'delivery_notes' => $old['fulfillment'] === 'delivery' ? $old['delivery_notes'] : '',
                'clear_cart'     => $mode === 'cart',
            ], array_map(fn ($i) => ['product_id' => (int) $i['product_id'], 'qty' => (int) $i['qty'], 'buyer_note' => (string) $i['buyer_note']], $items));
        } catch (OutOfStockException $e) {
            $errors['items'] = $e->getMessage() . ' Lower the quantity to continue.';
        } catch (PDOException $e) {
            $message = db_user_error($e);
            if ($message === null) {
                throw $e;
            }
            $errors['items'] = $message;
        }

        if (!$errors) {
            // new address: keep it in the address book too (if they left the box ticked)
            if ($old['fulfillment'] === 'delivery' && ($old['address_id'] === 'new' || !$addresses) && $old['save_address']) {
                try {
                    address_save($userId, $old['new_address'] + ['label' => 'Home', 'is_default' => !$addresses]);
                } catch (Throwable $e) {
                    error_log('checkout: saving the new address failed: ' . $e->getMessage());
                }
            }
            unset($_SESSION['buy_now']);
            redirect('checkout?placed=' . $orderId);
        }
    }
}

render('checkout', [
    'title'         => 'Checkout · MimiGuru Crafts',
    'items'         => $items,
    'total'         => $total,
    'mode'          => $mode,
    'addresses'     => $addresses,
    'user'          => $user,
    'paymentQr'     => ['url' => store_qr_url(), 'fixed_amount' => false],
    'pickupAddress' => config('PICKUP_ADDRESS'),
    'errors'        => $errors,
    'old'           => $old,
]);

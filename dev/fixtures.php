<?php
// fake data for dev/preview.php so FE can work without the database
// also shows what each array looks like. if you change a shape, update docs/CONTRACTS.md too

$categories = [
    ['id' => 1, 'name' => 'Crochet Plushies'],
    ['id' => 2, 'name' => 'Keychains'],
    ['id' => 3, 'name' => 'Bags & Pouches'],
];

$product = [
    'id' => 1, 'category_id' => 1, 'category_name' => 'Crochet Plushies',
    'name' => 'Mimi Bear Plushie (Small)', 'description' => 'Hand-crocheted bear, about 15 cm tall.',
    'price' => '450.00', 'stock' => 12, 'image_url' => null, 'qr_image_url' => null,
    'is_active' => true, 'created_at' => '2026-11-30 10:00:00+08', 'updated_at' => '2026-11-30 10:00:00+08',
];

$products = [
    $product,
    ['id' => 4, 'category_name' => 'Keychains', 'name' => 'Mini Bear Keychain', 'price' => '150.00', 'stock' => 30, 'image_url' => null] + $product,
    ['id' => 6, 'category_name' => 'Bags & Pouches', 'name' => 'Granny Square Tote', 'price' => '980.00', 'stock' => 3, 'image_url' => null] + $product,
    ['id' => 10, 'category_name' => 'Home Decor', 'name' => 'Mini Succulent Pot', 'price' => '200.00', 'stock' => 0, 'image_url' => null] + $product,
];

$cartItems = [
    ['product_id' => 1, 'name' => 'Mimi Bear Plushie (Small)', 'image_url' => null, 'unit_price' => '450.00', 'qty' => 2, 'line_total' => '900.00', 'buyer_note' => 'Pink ribbon', 'stock' => 12, 'is_active' => true],
    ['product_id' => 4, 'name' => 'Mini Bear Keychain', 'image_url' => null, 'unit_price' => '150.00', 'qty' => 1, 'line_total' => '150.00', 'buyer_note' => '', 'stock' => 30, 'is_active' => true],
];

$address = [
    'id' => 1, 'user_id' => 2, 'label' => 'Home', 'recipient_name' => 'Juana Dela Cruz', 'phone' => '09170000002',
    'street' => '12 Sampaguita St', 'barangay' => 'San Roque', 'city' => 'Marikina', 'province' => 'Metro Manila',
    'postal_code' => '1801', 'is_default' => true,
];

$user = [
    'id' => 2, 'username' => 'demo_buyer', 'first_name' => 'Juana', 'last_name' => 'Dela Cruz',
    'email' => 'buyer@mimiguru.test', 'contact_number' => '09170000002', 'role' => 'customer', 'is_active' => true,
];

$order = [
    'id' => 1042, 'user_id' => 2, 'status' => 'preparing', 'fulfillment' => 'delivery', 'payment_method' => 'ewallet',
    'payment_ref' => '1009 234 567890', 'recipient_name' => 'Juana Dela Cruz', 'phone' => '09170000002',
    'address_text' => '12 Sampaguita St, Brgy San Roque, Marikina, Metro Manila 1801', 'delivery_notes' => 'Leave with the guard',
    'total' => '1050.00', 'placed_at' => '2026-12-03 14:15:00+08', 'status_changed_at' => '2026-12-03 16:00:00+08', 'completed_at' => null,
    'customer_username' => 'demo_buyer', 'customer_name' => 'Juana Dela Cruz', 'customer_email' => 'buyer@mimiguru.test', 'customer_phone' => '09170000002',
    'items' => [
        ['product_id' => 1, 'product_name' => 'Mimi Bear Plushie (Small)', 'unit_price' => '450.00', 'qty' => 2, 'line_total' => '900.00', 'buyer_note' => 'Pink ribbon'],
        ['product_id' => 4, 'product_name' => 'Mini Bear Keychain', 'unit_price' => '150.00', 'qty' => 1, 'line_total' => '150.00', 'buyer_note' => ''],
    ],
];
$pendingPickup = ['id' => 1043, 'status' => 'pending', 'fulfillment' => 'pickup', 'payment_method' => 'cash_pickup', 'payment_ref' => null, 'address_text' => null, 'delivery_notes' => '', 'total' => '450.00'] + $order;
$readyPickup   = ['id' => 1039, 'status' => 'ready_for_pickup', 'fulfillment' => 'pickup', 'address_text' => null] + $order;
$onTheWay      = ['id' => 1040, 'status' => 'out_for_delivery', 'status_changed_at' => date('Y-m-d H:i:sP', strtotime('-2 days'))] + $order;
$done          = ['id' => 1031, 'status' => 'completed', 'completed_at' => '2026-11-25 10:00:00+08'] + $order;
$cancelled     = ['id' => 1029, 'status' => 'cancelled'] + $pendingPickup;
$orders = [$pendingPickup, $order, $readyPickup, $onTheWay, $done, $cancelled];

$salesDays = [];
for ($i = 29; $i >= 0; $i--) {
    $count = ($i % 4 === 0) ? 2 : (($i % 3 === 0) ? 1 : 0);
    $salesDays[] = ['day' => date('Y-m-d', strtotime("-{$i} days")), 'order_count' => $count, 'total' => number_format($count * 520, 2, '.', '')];
}

$customers = [
    ['id' => 2, 'username' => 'demo_buyer', 'first_name' => 'Juana', 'last_name' => 'Dela Cruz', 'email' => 'buyer@mimiguru.test',
     'contact_number' => '09170000002', 'is_active' => true, 'created_at' => '2026-11-30 10:00:00+08', 'order_count' => 3, 'total_spent' => '1050.00'],
];

// view name => variables
return [
    'home'                  => ['bestSellers' => $products],
    'products/index'        => ['products' => $products, 'categories' => $categories, 'filters' => ['q' => '', 'category_id' => null, 'sort' => 'newest']],
    'products/show'         => ['product' => $product],
    'cart'                  => ['items' => $cartItems, 'total' => '1050.00', 'isGuest' => false],
    'checkout'              => ['items' => $cartItems, 'total' => '1050.00', 'mode' => 'cart', 'addresses' => [$address], 'user' => $user,
                                'paymentQr' => ['url' => null, 'fixed_amount' => false], 'errors' => [], 'old' => []],
    'orders/index'          => ['orders' => array_map(fn ($o) => $o + ['actions' => order_next_statuses($o, 'customer')], $orders), 'facebookUrl' => config('SOCIALS')['Facebook']],
    'profile'               => ['user' => $user, 'addresses' => [$address, ['id' => 2, 'label' => 'Office', 'is_default' => false] + $address], 'tab' => $_GET['tab'] ?? 'info', 'editing' => !empty($_GET['edit']), 'errors' => [], 'old' => []],
    'admin/dashboard'       => ['admin' => $user + ['first_name' => 'Mimi'], 'stats' => ['sales_this_month' => '5230.00', 'pending_count' => 1, 'to_fulfil_count' => 2, 'low_stock_count' => 2],
                                'orders' => array_map(fn ($o) => $o + ['actions' => order_next_statuses($o, 'admin')], $orders), 'statusFilter' => null],
    'admin/inventory'       => ['products' => $products],
    'admin/product_form'    => ['product' => $product, 'categories' => $categories, 'errors' => [], 'old' => []],
    'admin/categories'      => ['categories' => array_map(fn ($c) => $c + ['product_count' => 3], $categories), 'errors' => []],
    'admin/customers'       => ['customers' => $customers],
    'admin/sales'           => ['days' => $salesDays, 'totalEarned' => number_format(array_sum(array_column($salesDays, 'total')), 2, '.', ''),
                                'orderCount' => array_sum(array_column($salesDays, 'order_count'))],
];

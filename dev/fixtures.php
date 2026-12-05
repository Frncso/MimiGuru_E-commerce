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
    'total' => '1050.00', 'payment_status' => 'unpaid', 'paid_at' => null, 'placed_at' => '2026-12-03 14:15:00+08', 'status_changed_at' => '2026-12-03 16:00:00+08', 'completed_at' => null,
    'customer_username' => 'demo_buyer', 'customer_name' => 'Juana Dela Cruz', 'customer_email' => 'buyer@mimiguru.test', 'customer_phone' => '09170000002',
    'items' => [
        ['product_id' => 1, 'product_name' => 'Mimi Bear Plushie (Small)', 'unit_price' => '450.00', 'qty' => 2, 'line_total' => '900.00', 'buyer_note' => 'Pink ribbon'],
        ['product_id' => 4, 'product_name' => 'Mini Bear Keychain', 'unit_price' => '150.00', 'qty' => 1, 'line_total' => '150.00', 'buyer_note' => ''],
    ],
];
$pendingPickup = ['id' => 1043, 'status' => 'pending', 'fulfillment' => 'pickup', 'payment_method' => 'cash_pickup', 'payment_ref' => null, 'address_text' => null, 'delivery_notes' => '', 'total' => '450.00'] + $order;
$readyPickup   = ['id' => 1039, 'status' => 'ready_for_pickup', 'fulfillment' => 'pickup', 'address_text' => null] + $order;
$onTheWay      = ['id' => 1040, 'status' => 'out_for_delivery', 'status_changed_at' => date('Y-m-d H:i:sP', strtotime('-2 days'))] + $order;
$done          = ['id' => 1031, 'status' => 'completed', 'completed_at' => '2026-11-25 10:00:00+08', 'payment_status' => 'paid'] + $order;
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

$stats = ['sales_this_month' => '5230.00', 'pending_count' => 12, 'to_fulfil_count' => 16, 'low_stock_count' => 2,
          'total_orders' => 128, 'total_products' => 45, 'total_sales' => '15800.00', 'unpaid_count' => 4];

$checkoutOld = [
    'fulfillment' => $_GET['fulfillment'] ?? 'delivery', 'payment_method' => 'ewallet', 'address_id' => '1', 'payment_ref' => '', 'delivery_notes' => '',
    'new_address' => ['recipient_name' => 'Juana Dela Cruz', 'phone' => '09170000002', 'street' => '', 'barangay' => '', 'city' => '', 'province' => '', 'postal_code' => ''],
    'save_address' => true,
];
$products = array_map(fn ($p) => $p + ['stock_status' => 'in_stock'], $products);

// view name => variables
return [
    'home'                  => ['bestSellers' => $products],
    'products/index'        => ['products' => $products, 'categories' => $categories, 'filters' => ['q' => '', 'category_id' => null, 'sort' => 'newest']],
    'products/show'         => ['product' => $product],
    'cart'                  => ['items' => $cartItems, 'total' => '1050.00', 'isGuest' => false],
    'checkout'              => ['items' => $cartItems, 'total' => '1050.00', 'mode' => 'cart', 'addresses' => [$address], 'user' => $user,
                                'paymentQr' => ['url' => store_qr_url(), 'fixed_amount' => false], 'pickupAddress' => config('PICKUP_ADDRESS'),
                                'errors' => [], 'old' => $checkoutOld],
    'checkout_done'         => ['order' => $order + ['status' => 'pending'], 'paymentQr' => ['url' => store_qr_url(), 'fixed_amount' => false]],
    'orders/index'          => ['orders' => array_map(fn ($o) => $o + ['actions' => order_next_statuses($o, 'customer')], $orders), 'facebookUrl' => config('SOCIALS')['Facebook']],
    'profile'               => ['user' => $user, 'addresses' => [$address, ['id' => 2, 'label' => 'Office', 'is_default' => false] + $address], 'tab' => $_GET['tab'] ?? 'info', 'editing' => !empty($_GET['edit']), 'errors' => [], 'old' => []],
    'admin/dashboard'       => ['admin' => $user + ['first_name' => 'Mimi'], 'stats' => $stats,
                                'statusCounts' => ['pending' => 12, 'preparing' => 8, 'ready_for_pickup' => 5, 'out_for_delivery' => 3, 'completed' => 100, 'cancelled' => 2],
                                'orders' => array_slice($orders, 0, 5), 'weeks' => [1 => '2800.00', 2 => '4000.00', 3 => '3100.00', 4 => '4400.00', 5 => '0.00']],
    'admin/orders'          => ['orders' => array_map(fn ($o) => $o + ['actions' => order_next_statuses($o, 'admin')], $orders), 'statusFilter' => null, 'paymentFilter' => null,
                                'openId' => 1042, 'counts' => ['pending' => 1, 'preparing' => 1, 'ready_for_pickup' => 1, 'out_for_delivery' => 1, 'completed' => 1, 'cancelled' => 1], 'unpaidCount' => 4, 'refundDueCount' => 1],
    'admin/inventory'       => ['products' => $products, 'categories' => $categories, 'q' => '',
                                'form' => ['open' => !empty($_GET['form']), 'product' => null, 'errors' => [], 'old' => []]],
    'admin/categories'      => ['categories' => array_map(fn ($c) => $c + ['product_count' => 3], $categories), 'errors' => [], 'old' => ['name' => '']],
    'admin/customers'       => ['customers' => $customers, 'q' => ''],
    'admin/sales'           => ['days' => $salesDays, 'totalEarned' => array_sum(array_column($salesDays, 'total')),
                                'orderCount' => array_sum(array_column($salesDays, 'order_count')),
                                'topProducts' => [['product_id' => 1, 'product_name' => 'Mimi Bear Plushie (Small)', 'qty_sold' => 24], ['product_id' => 4, 'product_name' => 'Mini Bear Keychain', 'qty_sold' => 18]]],
];

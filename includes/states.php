<?php
// every "what state is this thing in, and where can it go next" rule lives here.
// views and controllers ask these functions instead of comparing status strings themselves.
// the database checks the same rules again (sql/02_triggers.sql, sql/11_states.sql), so if you
// change a table here, change the sql too. the full picture with diagrams is in docs/STATES.md

// ---------- 1. order status ----------

const ORDER_STATUSES = [
    'pending'          => 'Pending',
    'preparing'        => 'Preparing',
    'ready_for_pickup' => 'Ready for Pickup',
    'out_for_delivery' => 'Out for Delivery',
    'completed'        => 'Completed',
    'cancelled'        => 'Cancelled',
];

// from => [to => who can make that move]. 'system' = the hourly auto complete (pg_cron)
const ORDER_FLOW = [
    'pending'          => ['preparing' => ['admin'], 'cancelled' => ['admin', 'customer']],
    'preparing'        => ['ready_for_pickup' => ['admin'], 'out_for_delivery' => ['admin'], 'cancelled' => ['admin']],
    'ready_for_pickup' => ['completed' => ['admin', 'customer', 'system'], 'cancelled' => ['admin']],
    'out_for_delivery' => ['completed' => ['customer', 'system'], 'cancelled' => ['admin']],
    'completed'        => [],
    'cancelled'        => [],
];

// statuses that only make sense for one kind of order
const ORDER_STATUS_ONLY_FOR = ['ready_for_pickup' => 'pickup', 'out_for_delivery' => 'delivery'];

// the buyer has the item (or can get it) and we're waiting for them to press "Order Received"
const ORDER_WAITING_ON_BUYER = ['ready_for_pickup', 'out_for_delivery'];

const FULFILLMENT_TYPES = ['pickup' => 'Pickup', 'delivery' => 'Delivery'];

const AUTO_COMPLETE_DAYS = 7;

function order_status_label(string $status): string
{
    return ORDER_STATUSES[$status] ?? $status;
}

// where the order can go next for this person. $actor is 'admin' or 'customer'
// use it for the buttons, then check again with order_can_transition() before saving
function order_next_statuses(array $order, string $actor): array
{
    $next = [];
    foreach (ORDER_FLOW[$order['status']] ?? [] as $to => $actors) {
        $onlyFor = ORDER_STATUS_ONLY_FOR[$to] ?? null;
        if (in_array($actor, $actors, true) && ($onlyFor === null || $onlyFor === $order['fulfillment'])) {
            $next[] = $to;
        }
    }
    return $next;
}

function order_can_transition(array $order, string $to, string $actor): bool
{
    return in_array($to, order_next_statuses($order, $actor), true);
}

function order_is_final(array $order): bool
{
    return (ORDER_FLOW[$order['status']] ?? []) === [];
}

function order_is_waiting_on_buyer(array $order): bool
{
    return in_array($order['status'], ORDER_WAITING_ON_BUYER, true);
}

// the happy path for the tracker on /orders: pending, preparing, ready/out, completed
function order_steps(string $fulfillment): array
{
    $handOff = $fulfillment === 'pickup' ? 'ready_for_pickup' : 'out_for_delivery';
    return ['pending', 'preparing', $handOff, 'completed'];
}

// how far along the tracker is: 0 to 3, or -1 if cancelled
function order_step_index(array $order): int
{
    if ($order['status'] === 'cancelled') {
        return -1;
    }
    $index = array_search($order['status'], order_steps($order['fulfillment']), true);
    return $index === false ? 0 : $index;
}

// button text
function order_action_label(string $to, string $actor): string
{
    if ($actor === 'customer') {
        return $to === 'completed' ? 'Order Received' : 'Cancel Order';
    }
    return match ($to) {
        'preparing'        => 'Start Preparing',
        'ready_for_pickup' => 'Mark Ready for Pickup',
        'out_for_delivery' => 'Mark Out for Delivery',
        'completed'        => 'Mark Picked Up',
        'cancelled'        => 'Cancel Order',
        default            => order_status_label($to),
    };
}

// the sentence under the tracker on /orders
function order_buyer_message(array $order): string
{
    return match ($order['status']) {
        'pending'          => "We've received your order and will start on it soon.",
        'preparing'        => 'Your order is being handcrafted with care.',
        'ready_for_pickup' => 'Your order is ready for pickup. Please confirm once you have it.',
        'out_for_delivery' => "Your order is on its way. Please confirm once you've received it.",
        'completed'        => 'Thanks for confirming! Enjoyed your order? Tell your friends about MimiGuru Crafts.',
        'cancelled'        => 'This order was cancelled, so nothing will be made or sent.',
        default            => '',
    };
}

// whole days left before auto complete (out for delivery / ready for pickup), at least 1
function order_days_left(array $order): int
{
    $since = (time() - strtotime((string) $order['status_changed_at'])) / 86400;
    return max(1, AUTO_COMPLETE_DAYS - (int) floor($since));
}

// MG-0042 style number for the order pages
function order_code($id): string
{
    return 'MG-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

// shared by actions/order_cancel.php and order_received.php
// checks it's their order and the move is allowed, saves it, then goes back to /orders
function order_customer_move(array $user, ?int $orderId, string $to, string $doneMessage): never
{
    $order = $orderId ? order_find_for_user($orderId, (int) $user['id']) : null;
    if (!$order) {
        abort(404, "We couldn't find that order.");
    }
    if (!order_can_transition($order, $to, 'customer')) {
        flash('error', "This order can't be changed anymore. It's " . strtolower(order_status_label($order['status'])) . ' now.');
        redirect('orders#order-' . $orderId);
    }
    try {
        $saved = order_set_status($orderId, $order['status'], $to, (int) $user['id'], 'customer');
    } catch (PDOException $e) {
        $message = db_user_error($e);
        if ($message === null) {
            throw $e;
        }
        flash('error', $message);
        redirect('orders#order-' . $orderId);
    }
    flash($saved ? 'success' : 'error', $saved ? $doneMessage : 'The shop just updated this order. Take a look at its new status.');
    redirect('orders#order-' . $orderId);
}

// ---------- 2. payment ----------
// orders.payment_status is what the owner sets by hand: unpaid, paid, refunded.
// what people see also depends on the order (cancelled? cash or e-wallet?), see order_payment_state()

const PAYMENT_METHODS = ['ewallet' => 'E-wallet (GCash/Maya QR)', 'cash_pickup' => 'Cash on Pickup'];

// a payment method that only works with one kind of order
const PAYMENT_ONLY_FOR = ['cash_pickup' => 'pickup'];

// from => [to => does the order have to be cancelled? true / false / null = doesn't matter]
const PAYMENT_FLOW = [
    'unpaid'   => ['paid' => false],
    'paid'     => ['unpaid' => false, 'refunded' => true],
    'refunded' => [],
];

// what each payment state looks like. tone = the css pill (pay-*)
const PAYMENT_STATES = [
    'checking'      => ['admin' => 'Unpaid',        'buyer' => 'Payment being checked', 'tone' => 'unpaid'],
    'pay_at_pickup' => ['admin' => 'Unpaid',        'buyer' => 'Pay at pickup',         'tone' => 'unpaid'],
    'paid'          => ['admin' => 'Paid',          'buyer' => 'Paid',                  'tone' => 'paid'],
    'refund_due'    => ['admin' => 'Refund due',    'buyer' => 'Refund on the way',     'tone' => 'refund'],
    'refunded'      => ['admin' => 'Refunded',      'buyer' => 'Refunded',              'tone' => 'paid'],
    'void'          => ['admin' => 'Nothing to pay', 'buyer' => 'Nothing to pay',       'tone' => 'muted'],
];

function order_payment_state(array $order): string
{
    $paid = $order['payment_status'] ?? 'unpaid';
    $cancelled = $order['status'] === 'cancelled';
    return match (true) {
        $paid === 'refunded'          => 'refunded',
        $paid === 'paid' && $cancelled => 'refund_due',
        $paid === 'paid'              => 'paid',
        $cancelled                    => 'void',
        $order['payment_method'] === 'cash_pickup' => 'pay_at_pickup',
        default                       => 'checking',
    };
}

function order_payment_label(array $order, string $who): string
{
    return PAYMENT_STATES[order_payment_state($order)][$who];
}

// what the owner can press on /admin/orders: [] or some of 'paid', 'unpaid', 'refunded'
function order_payment_moves(array $order): array
{
    $moves = [];
    $cancelled = $order['status'] === 'cancelled';
    foreach (PAYMENT_FLOW[$order['payment_status'] ?? 'unpaid'] ?? [] as $to => $needsCancelled) {
        if ($needsCancelled === null || $needsCancelled === $cancelled) {
            $moves[] = $to;
        }
    }
    return $moves;
}

function order_payment_action_label(string $to, array $order): string
{
    return match ($to) {
        'paid'     => $order['payment_method'] === 'ewallet' ? 'I got the money, mark paid' : 'Mark paid',
        'unpaid'   => 'Mark as unpaid',
        'refunded' => 'I sent it back, mark refunded',
        default    => $to,
    };
}

function payment_method_allowed(string $method, string $fulfillment): bool
{
    return isset(PAYMENT_METHODS[$method]) && (PAYMENT_ONLY_FOR[$method] ?? $fulfillment) === $fulfillment;
}

// ---------- 3. stock ----------
// same 5 as v_inventory.stock_status and the dashboard's low stock card

const LOW_STOCK_AT = 5;

// 'out', 'low' or 'in'
function stock_state(int $stock): string
{
    return $stock < 1 ? 'out' : ($stock <= LOW_STOCK_AT ? 'low' : 'in');
}

function stock_label(int $stock): string
{
    return match (stock_state($stock)) {
        'out'   => 'Sold out for now',
        'low'   => "Only {$stock} left",
        default => "{$stock} in stock",
    };
}

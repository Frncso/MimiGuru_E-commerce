<?php
// order statuses
// pending -> preparing -> ready_for_pickup (pickup) or out_for_delivery (delivery) -> completed
// can be cancelled anytime before completed
// completed is set by the buyer, the admin (pickup only), or automatically after 7 days (sql/04_cron.sql)

const ORDER_STATUSES = [
    'pending'          => 'Pending',
    'preparing'        => 'Preparing',
    'ready_for_pickup' => 'Ready for Pickup',
    'out_for_delivery' => 'Out for Delivery',
    'completed'        => 'Completed',
    'cancelled'        => 'Cancelled',
];

const FULFILLMENT_TYPES = ['pickup' => 'Pickup', 'delivery' => 'Delivery'];

const PAYMENT_METHODS = ['ewallet' => 'E-wallet (GCash/Maya QR)', 'cash_pickup' => 'Cash on Pickup'];

const AUTO_COMPLETE_DAYS = 7;

function order_status_label(string $status): string
{
    return ORDER_STATUSES[$status] ?? $status;
}

// what status the order can move to next. $actor is 'admin' or 'customer'
// use this for the buttons, then check again with order_can_transition() before saving
function order_next_statuses(array $order, string $actor): array
{
    $status = $order['status'];
    $isPickup = $order['fulfillment'] === 'pickup';

    if ($actor === 'admin') {
        return match ($status) {
            'pending'          => ['preparing', 'cancelled'],
            'preparing'        => [$isPickup ? 'ready_for_pickup' : 'out_for_delivery', 'cancelled'],
            'ready_for_pickup' => ['completed', 'cancelled'],
            'out_for_delivery' => ['cancelled'],
            default            => [],
        };
    }

    return match ($status) {
        'pending'                              => ['cancelled'],
        'ready_for_pickup', 'out_for_delivery' => ['completed'],
        default                                => [],
    };
}

function order_can_transition(array $order, string $to, string $actor): bool
{
    return in_array($to, order_next_statuses($order, $actor), true);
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
        $saved = order_set_status($orderId, $order['status'], $to, (int) $user['id']);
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

// MG-0042 style number for the order pages
function order_code($id): string
{
    return 'MG-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

// whole days left before auto complete (out for delivery / ready for pickup), at least 1
function order_days_left(array $order): int
{
    $since = (time() - strtotime((string) $order['status_changed_at'])) / 86400;
    return max(1, AUTO_COMPLETE_DAYS - (int) floor($since));
}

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

<?php
// orders, order_items, order_status_log
//
// order row: id, user_id, status, fulfillment, payment_method, payment_ref, recipient_name, phone,
//            address_text, delivery_notes, total, payment_status, paid_at, placed_at, status_changed_at, completed_at
// the allowed statuses and moves are in includes/states.php
// admin rows also have: customer_username, customer_name, customer_email, customer_phone
// 'items' => [[product_id, product_name, unit_price, qty, line_total, buyer_note], ...]

class OutOfStockException extends RuntimeException
{
    public function __construct(public readonly string $productName, public readonly int $available)
    {
        parent::__construct("Only {$available} left of {$productName}.");
    }
}

// the database does all of it: select order_place(...) from sql/04_functions.sql
// pass $lines as json, p_clear_cart = true for cart checkout, false for buy now
// SQLSTATE MG001 = not enough stock, DETAIL has {"product_name", "available"} -> throw OutOfStockException
// SQLSTATE MG003 = bad input, the message is already readable, show it as a flash
//
// $header: fulfillment, payment_method, payment_ref, recipient_name, phone, address_text, delivery_notes
// $lines: [['product_id' => 3, 'qty' => 2, 'buyer_note' => '...'], ...]
function order_place(int $userId, array $header, array $lines): int
{
    try {
        return (int) db_value(
            'SELECT order_place(:user, :fulfillment, :payment_method, :payment_ref, :recipient_name, :phone,
                                :address_text, :delivery_notes, :lines::jsonb, :clear_cart)',
            [
                'user'           => $userId,
                'fulfillment'    => $header['fulfillment'],
                'payment_method' => $header['payment_method'],
                'payment_ref'    => ($header['payment_ref'] ?? '') !== '' ? $header['payment_ref'] : null,
                'recipient_name' => $header['recipient_name'],
                'phone'          => $header['phone'],
                'address_text'   => ($header['address_text'] ?? '') !== '' ? $header['address_text'] : null,
                'delivery_notes' => (string) ($header['delivery_notes'] ?? ''),
                'lines'          => json_encode(array_values($lines)),
                'clear_cart'     => ($header['clear_cart'] ?? true) ? 'true' : 'false',
            ]
        );
    } catch (PDOException $e) {
        if (($e->errorInfo[0] ?? '') === 'MG001' && preg_match('/DETAIL:\s*(\{.*\})/', (string) ($e->errorInfo[2] ?? ''), $m)) {
            $detail = json_decode($m[1], true) ?: [];
            throw new OutOfStockException((string) ($detail['product_name'] ?? 'that item'), (int) ($detail['available'] ?? 0));
        }
        throw $e;
    }
}

// my orders page, newest first, with items
function orders_for_user(int $userId): array
{
    $orders = db_all('SELECT * FROM orders WHERE user_id = :user ORDER BY placed_at DESC, id DESC', ['user' => $userId]);
    return orders_attach_items($orders);
}

// null if it's not their order
function order_find_for_user(int $orderId, int $userId): ?array
{
    $order = db_one('SELECT * FROM orders WHERE id = :id AND user_id = :user', ['id' => $orderId, 'user' => $userId]);
    return $order ? orders_attach_items([$order])[0] : null;
}

// admin, with customer info and items
function order_find(int $orderId): ?array
{
    $order = db_one('SELECT * FROM v_orders_admin WHERE id = :id', ['id' => $orderId]);
    return $order ? orders_attach_items([$order])[0] : null;
}

// admin orders page, newest first. $status null = all
// $payment 'unpaid' = still waiting for the owner to confirm the money (not cancelled)
// $payment 'refund_due' = cancelled after it was paid, so the owner owes the buyer
function orders_admin_list(?string $status = null, int $limit = 100, ?string $payment = null): array
{
    $where = [];
    $params = ['limit' => $limit];
    if ($status !== null) {
        $where[] = 'status = :status';
        $params['status'] = $status;
    }
    if ($payment === 'unpaid') {
        $where[] = "payment_status = 'unpaid' AND status <> 'cancelled'";
    } elseif ($payment === 'refund_due') {
        $where[] = "payment_status = 'paid' AND status = 'cancelled'";
    }
    $sql = 'SELECT * FROM v_orders_admin' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ' ORDER BY placed_at DESC, id DESC LIMIT :limit';
    return orders_attach_items(db_all($sql, $params));
}

// controller already checked order_can_transition(). $role is 'admin' or 'customer' (who pressed the button)
// false = someone changed it first. the triggers log it and restock cancelled orders
function order_set_status(int $orderId, string $from, string $to, int $actorId, string $role): bool
{
    return (bool) db_value('SELECT order_set_status(:id, :from, :to, :actor, :role)', [
        'id'    => $orderId,
        'from'  => $from,
        'to'    => $to,
        'actor' => $actorId,
        'role'  => $role,
    ]);
}

// backup in case pg_cron doesn't run, just do: select auto_complete_orders()
function orders_auto_complete(): int
{
    return (int) db_value('SELECT auto_complete_orders()');
}

// from_status, to_status, changed_at, changed_by_name
function order_status_history(int $orderId): array
{
    return db_all('SELECT from_status, to_status, changed_at, changed_by_name FROM v_order_history
                    WHERE order_id = :id ORDER BY changed_at', ['id' => $orderId]);
}

// adds 'items' to each order in 1 query (with the product photo for the order page)
function orders_attach_items(array $orders): array
{
    if (!$orders) {
        return [];
    }
    $ids = '{' . implode(',', array_map(fn ($o) => (int) $o['id'], $orders)) . '}';
    $rows = db_all(
        'SELECT oi.order_id, oi.product_id, oi.product_name, oi.unit_price, oi.qty, oi.line_total, oi.buyer_note, p.image_url
           FROM order_items oi JOIN products p ON p.id = oi.product_id
          WHERE oi.order_id = ANY(:ids::bigint[]) ORDER BY oi.id',
        ['ids' => $ids]
    );
    $byOrder = [];
    foreach ($rows as $row) {
        $byOrder[$row['order_id']][] = $row;
    }
    foreach ($orders as &$order) {
        $order['items'] = $byOrder[$order['id']] ?? [];
    }
    return $orders;
}

// red dot on "Orders" in the header: orders waiting for the buyer to confirm
function orders_waiting_on_buyer(int $userId): int
{
    return (int) db_value(
        'SELECT count(*) FROM orders WHERE user_id = :user AND status = ANY(:statuses::text[])',
        ['user' => $userId, 'statuses' => '{' . implode(',', ORDER_WAITING_ON_BUYER) . '}']
    );
}

// owner checked their e-wallet: $from -> $to ('unpaid', 'paid', 'refunded')
// controller already checked order_payment_moves(). false = it wasn't $from anymore (double click, other tab)
// paid_at keeps the day the money came in, even after a refund
function order_set_payment(int $orderId, string $from, string $to): bool
{
    return db_exec(
        "UPDATE orders SET payment_status = :to,
                paid_at = CASE CAST(:to_again AS text) WHEN 'paid' THEN now() WHEN 'unpaid' THEN NULL ELSE paid_at END
          WHERE id = :id AND payment_status = :from",
        ['id' => $orderId, 'from' => $from, 'to' => $to, 'to_again' => $to]
    ) > 0;
}

// cancelled orders the owner was already paid for (they owe the buyer a refund)
function orders_refund_due_count(): int
{
    return (int) db_value("SELECT count(*) FROM orders WHERE payment_status = 'paid' AND status = 'cancelled'");
}

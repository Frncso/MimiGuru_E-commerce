<?php
// orders, order_items, order_status_log
//
// order row: id, user_id, status, fulfillment, payment_method, payment_ref, recipient_name, phone,
//            address_text, delivery_notes, total, placed_at, status_changed_at, completed_at
// admin rows also have: customer_username, customer_name, customer_email, customer_phone
// 'items' => [[product_id, product_name, unit_price, qty, line_total, buyer_note], ...]

class OutOfStockException extends RuntimeException
{
    public function __construct(public readonly string $productName, public readonly int $available)
    {
        parent::__construct("Only {$available} left of {$productName}.");
    }
}

// do all of this in ONE transaction (db_transaction):
// 1. per item: UPDATE products SET stock = stock - :qty WHERE id = :id AND is_active AND stock >= :qty
//    if 0 rows changed -> throw OutOfStockException (rolls back everything)
// 2. insert into orders, status pending. compute the total from the db prices, not from the form
// 3. insert order_items, copy the product name and price
// 4. insert into order_status_log (null -> pending)
//
// $header: fulfillment, payment_method, payment_ref, recipient_name, phone, address_text, delivery_notes
// $lines: [['product_id' => 3, 'qty' => 2, 'buyer_note' => '...'], ...]
function order_place(int $userId, array $header, array $lines): int
{
    todo('order_place (DB)');
}

// my orders page, newest first, with items
function orders_for_user(int $userId): array
{
    todo('orders_for_user (DB)');
}

// null if it's not their order
function order_find_for_user(int $orderId, int $userId): ?array
{
    todo('order_find_for_user (DB)');
}

// admin, with customer info and items
function order_find(int $orderId): ?array
{
    todo('order_find (DB)');
}

// admin dashboard, newest first. $status null = all
function orders_admin_list(?string $status = null, int $limit = 100): array
{
    todo('orders_admin_list (DB)');
}

// controller already checked order_can_transition(). in one transaction:
// UPDATE orders SET status = :to, status_changed_at = now() (+ completed_at if completed)
//   WHERE id = :id AND status = :from   <- 0 rows means someone changed it first, return false
// insert into order_status_log
// if cancelled, put the qty back in products.stock
// $actorId null = system
function order_set_status(int $orderId, string $from, string $to, ?int $actorId): bool
{
    todo('order_set_status (DB)');
}

// backup in case pg_cron doesn't run, just do: select auto_complete_orders()
function orders_auto_complete(): int
{
    todo('orders_auto_complete (DB)');
}

// from_status, to_status, changed_at, changed_by_name
function order_status_history(int $orderId): array
{
    todo('order_status_history (DB)');
}

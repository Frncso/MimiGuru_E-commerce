<?php
/**
 * orders, order_items, order_status_log. Owner: database developer.
 *
 * Order row: id, user_id, status, fulfillment, payment_method, payment_ref, recipient_name, phone,
 *            address_text, delivery_notes, total, placed_at, status_changed_at, completed_at
 * Admin rows also carry: customer_username, customer_name, customer_email, customer_phone
 * With items: 'items' => [ [product_id, product_name, unit_price, qty, line_total, buyer_note], ... ]
 */

class OutOfStockException extends RuntimeException
{
    public function __construct(public readonly string $productName, public readonly int $available)
    {
        parent::__construct("Only {$available} left of {$productName}.");
    }
}

/**
 * Create the order in ONE transaction:
 *   1. for each line: UPDATE products SET stock = stock - :qty WHERE id = :id AND is_active AND stock >= :qty
 *      → 0 rows changed: throw OutOfStockException (everything rolls back)
 *   2. INSERT orders (status 'pending', total = sum of line totals computed from DB prices)
 *   3. INSERT order_items with product name and unit price copied from products
 *   4. INSERT order_status_log (null → pending, changed_by = $userId)
 *
 * @param array $header fulfillment, payment_method, payment_ref, recipient_name, phone, address_text, delivery_notes
 * @param array $lines  [ ['product_id' => 3, 'qty' => 2, 'buyer_note' => '...'], ... ]  (prices are NOT trusted from here)
 * @return int new order id
 * @throws OutOfStockException
 */
function order_place(int $userId, array $header, array $lines): int
{
    todo('order_place (DB)');
}

/** My Orders page: newest first, each with 'items'. */
function orders_for_user(int $userId): array
{
    todo('orders_for_user (DB)');
}

/** One order, only if it belongs to $userId. With 'items'. */
function order_find_for_user(int $orderId, int $userId): ?array
{
    todo('order_find_for_user (DB)');
}

/** Admin: one order with customer fields and 'items'. */
function order_find(int $orderId): ?array
{
    todo('order_find (DB)');
}

/**
 * Admin dashboard table: newest first, with customer fields and 'items'.
 * @param string|null $status one of ORDER_STATUSES keys, or null for all
 */
function orders_admin_list(?string $status = null, int $limit = 100): array
{
    todo('orders_admin_list (DB)');
}

/**
 * Change status in one transaction. The caller has already checked order_can_transition().
 *   UPDATE orders SET status = :to, status_changed_at = now(), completed_at = (now() if completed)
 *     WHERE id = :id AND status = :from      ← 0 rows means someone else changed it first: return false
 *   INSERT order_status_log (from, to, changed_by = $actorId)
 *   If $to is 'cancelled': add each order_items qty back to products.stock
 *
 * @param int|null $actorId user id, or null when the system does it
 * @return bool false if the order was no longer in $from
 */
function order_set_status(int $orderId, string $from, string $to, ?int $actorId): bool
{
    todo('order_set_status (DB)');
}

/**
 * Backup for the pg_cron job in sql/cron.sql (same SQL). Completes orders that have been
 * ready_for_pickup / out_for_delivery for AUTO_COMPLETE_DAYS days. @return int orders completed
 */
function orders_auto_complete(): int
{
    todo('orders_auto_complete (DB)');
}

/** @return array status timeline for one order: from_status, to_status, changed_at, changed_by_name */
function order_status_history(int $orderId): array
{
    todo('order_status_history (DB)');
}

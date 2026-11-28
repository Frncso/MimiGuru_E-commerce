<?php
/**
 * cart_items table (logged-in users). Owner: database developer.
 * Guest carts live in the session: see includes/cart.php.
 *
 * Cart line shape (also what views/cart.php and views/checkout.php receive):
 *   product_id, name, image_url, unit_price, qty, line_total, buyer_note, stock, is_active
 */

/** @return array cart lines for this user, oldest first */
function cart_items(int $userId): array
{
    todo('cart_items (DB)');
}

/** Total units, for the header badge. */
function cart_count(int $userId): int
{
    todo('cart_count (DB)');
}

/**
 * Add qty to the line (insert or increase). Caps the result at the product's stock.
 * A non-empty $note replaces the old note.
 * @return int the line's qty after the change
 */
function cart_add(int $userId, int $productId, int $qty, string $note = ''): int
{
    todo('cart_add (DB)');
}

/** Set an exact qty (capped at stock). qty < 1 removes the line. @return int qty after the change */
function cart_set_qty(int $userId, int $productId, int $qty): int
{
    todo('cart_set_qty (DB)');
}

function cart_remove(int $userId, int $productId): void
{
    todo('cart_remove (DB)');
}

function cart_clear(int $userId): void
{
    todo('cart_clear (DB)');
}

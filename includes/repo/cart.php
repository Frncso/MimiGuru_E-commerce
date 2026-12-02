<?php
// cart_items table (logged in users only, guest cart is in includes/cart.php)
//
// cart line: product_id, name, image_url, unit_price, qty, line_total, buyer_note, stock, is_active

function cart_items(int $userId): array
{
    return db_all(
        'SELECT product_id, name, image_url, unit_price, qty, line_total, buyer_note, stock, is_active
           FROM v_cart_lines WHERE user_id = :user ORDER BY added_at',
        ['user' => $userId]
    );
}

// total qty for the cart icon
function cart_count(int $userId): int
{
    return (int) db_value('SELECT coalesce(sum(qty), 0) FROM cart_items WHERE user_id = :user', ['user' => $userId]);
}

// insert or add to the qty, but never more than the stock -> select cart_add(...)
// replace the note only if a new one is given. returns the qty after
function cart_add(int $userId, int $productId, int $qty, string $note = ''): int
{
    return (int) db_value('SELECT cart_add(:user, :product, :qty, :note)',
        ['user' => $userId, 'product' => $productId, 'qty' => $qty, 'note' => $note]);
}

// set exact qty (max = stock), below 1 removes it. returns the qty after
function cart_set_qty(int $userId, int $productId, int $qty): int
{
    return (int) db_value('SELECT cart_set_qty(:user, :product, :qty)',
        ['user' => $userId, 'product' => $productId, 'qty' => $qty]);
}

function cart_remove(int $userId, int $productId): void
{
    db_exec('DELETE FROM cart_items WHERE user_id = :user AND product_id = :product', ['user' => $userId, 'product' => $productId]);
}

function cart_clear(int $userId): void
{
    db_exec('DELETE FROM cart_items WHERE user_id = :user', ['user' => $userId]);
}

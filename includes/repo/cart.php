<?php
// cart_items table (logged in users only, guest cart is in includes/cart.php)
//
// cart line: product_id, name, image_url, unit_price, qty, line_total, buyer_note, stock, is_active

function cart_items(int $userId): array
{
    todo('cart_items (DB)');
}

// total qty for the cart icon
function cart_count(int $userId): int
{
    todo('cart_count (DB)');
}

// insert or add to the qty, but never more than the stock -> select cart_add(...)
// replace the note only if a new one is given. returns the qty after
function cart_add(int $userId, int $productId, int $qty, string $note = ''): int
{
    todo('cart_add (DB)');
}

// set exact qty (max = stock), below 1 removes it. returns the qty after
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

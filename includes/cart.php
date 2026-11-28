<?php
/**
 * Guest cart (PHP session) and the switch between guest and account carts. Owner: back-end.
 *
 * Guests:     $_SESSION['cart'] = [product_id => ['qty' => 2, 'note' => 'blue ribbon'], ...]
 * Logged in:  rows in cart_items (includes/repo/cart.php, DB developer)
 * On login:   cart_merge_guest_into($userId) moves the session cart into cart_items.
 */

function guest_cart(): array
{
    return $_SESSION['cart'] ?? [];
}

function guest_cart_add(int $productId, int $qty, string $note = ''): void
{
    $current = $_SESSION['cart'][$productId]['qty'] ?? 0;
    $_SESSION['cart'][$productId] = [
        'qty'  => $current + $qty,
        'note' => $note !== '' ? $note : ($_SESSION['cart'][$productId]['note'] ?? ''),
    ];
}

function guest_cart_set_qty(int $productId, int $qty): void
{
    if ($qty < 1) {
        guest_cart_remove($productId);
        return;
    }
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['qty'] = $qty;
    }
}

function guest_cart_remove(int $productId): void
{
    unset($_SESSION['cart'][$productId]);
}

/** Called right after login_user(). Quantities add up; cart_add() caps them at stock. */
function cart_merge_guest_into(int $userId): void
{
    foreach (guest_cart() as $productId => $item) {
        cart_add($userId, (int) $productId, (int) $item['qty'], (string) ($item['note'] ?? ''));
    }
    unset($_SESSION['cart']);
}

/** Item count for the header badge. Never breaks the page. */
function cart_badge_count(?array $user): int
{
    if ($user === null) {
        return array_sum(array_column(guest_cart(), 'qty'));
    }
    try {
        return cart_count((int) $user['id']);
    } catch (Throwable $e) {
        return 0; // cart repo not built yet, or DB hiccup
    }
}

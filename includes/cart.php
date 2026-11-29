<?php
// guest cart is saved in the session:
// $_SESSION['cart'] = [product_id => ['qty' => 2, 'note' => 'blue ribbon']]
// logged in users use the cart_items table instead (includes/repo/cart.php)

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

// call right after login, moves the guest cart into the db
function cart_merge_guest_into(int $userId): void
{
    foreach (guest_cart() as $productId => $item) {
        cart_add($userId, (int) $productId, (int) $item['qty'], (string) ($item['note'] ?? ''));
    }
    unset($_SESSION['cart']);
}

// number on the cart icon. returns 0 instead of breaking the page
function cart_badge_count(?array $user): int
{
    if ($user === null) {
        return array_sum(array_column(guest_cart(), 'qty'));
    }
    try {
        return cart_count((int) $user['id']);
    } catch (Throwable $e) {
        return 0;
    }
}

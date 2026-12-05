# States

Everything in the shop that moves from one state to another, where the rules live, and who checks them.
The rules are in `includes/states.php` (PHP) and the database checks the important ones again with triggers, so a bug in a page can't break an order.

If you add a state or a move, change it in `includes/states.php` first, then the trigger, then this file.

## 1. Order status

Rules: `ORDER_FLOW` in `includes/states.php`. Database: `orders_before_update` (02_triggers.sql). Every change goes in `order_status_log`.

```mermaid
stateDiagram-v2
  [*] --> pending: buyer places order
  pending --> preparing: admin
  pending --> cancelled: admin or buyer
  preparing --> ready_for_pickup: admin (pickup only)
  preparing --> out_for_delivery: admin (delivery only)
  preparing --> cancelled: admin
  ready_for_pickup --> completed: admin, buyer, or 7 days (cron)
  ready_for_pickup --> cancelled: admin
  out_for_delivery --> completed: buyer, or 7 days (cron)
  out_for_delivery --> cancelled: admin
  completed --> [*]
  cancelled --> [*]
```

- Who can do what: `order_next_statuses($order, 'admin'|'customer')`, `order_can_transition()`.
- Pickup orders never go out for delivery and the other way around (`ORDER_STATUS_ONLY_FOR`).
- `ready_for_pickup` and `out_for_delivery` are "waiting on the buyer" (`ORDER_WAITING_ON_BUYER`). After `AUTO_COMPLETE_DAYS` (7) the cron job in 07_cron.sql completes them.
- Cancelling puts the stock back (trigger).
- `order_set_status()` only updates `WHERE status = :from`, so if 2 people press buttons at the same time, the second one gets "someone already changed this order".

## 2. Payment

Rules: `PAYMENT_FLOW` in `includes/states.php`. Database: `orders_payment_guard` (11_states.sql), error code `MG002`.

```mermaid
stateDiagram-v2
  [*] --> unpaid: order placed
  unpaid --> paid: owner checked the e-wallet / cash picked up
  paid --> unpaid: owner undoes a mistake (order not cancelled)
  paid --> refunded: order cancelled and money sent back
  refunded --> [*]
```

What people see is worked out from payment + order status (`order_payment_state()`, `PAYMENT_STATES`):

| Shown as | When | Admin sees | Buyer sees |
|---|---|---|---|
| `checking` | e-wallet, unpaid, not cancelled | Unpaid | Checking your payment |
| `pay_at_pickup` | cash, unpaid, not cancelled | Unpaid | Pay when you pick it up |
| `paid` | paid, not cancelled | Paid | Paid |
| `refund_due` | paid, cancelled | Refund due | Refund on the way |
| `refunded` | refunded | Refunded | Refunded |
| `void` | unpaid, cancelled | No payment | No payment needed |

- Cash on Pickup turns paid by itself when the order is completed (`orders_cash_paid` trigger).
- Cash on Pickup is only for pickup orders (`PAYMENT_ONLY_FOR`, `payment_method_allowed()`). The checkout radio has `data-only-for="pickup"` so the JS greys it out too.
- The admin order list has a "Refund due" filter that shows up when there's at least one.

## 3. Stock

`stock_state($stock)`: `in` (more than `LOW_STOCK_AT` = 5), `low` (1 to 5), `out` (0). `stock_label()` gives the text. Product cards, the product popup and the inventory table all use it. Sold out products can't be added to the cart (cart_add answers 409).

## 4. Buttons (JS, assets/js/app.js)

Every POST form's submit button goes:

```
idle -> busy (sending, can't click again) -> back to idle when the page loads
```

Add-to-cart buttons with `data-ajax-cart` go `idle -> busy -> done ("Added") -> idle after 1.6s`, and the cart badge bumps.

## 5. Toasts (views/_flashes.php)

`flash()` messages show as toasts. `success` and `info` hide after 5 seconds, `error` stays until closed. Each toast has `data-state` with its type.

## Where to look in the HTML

Anything with a state prints it as `data-state="..."`: order cards (buyer), order rows (admin, plus `data-payment-state`), product cards and stock notes, buttons, toasts. CSS styles off it, and tests or scripts can read it without parsing the text.

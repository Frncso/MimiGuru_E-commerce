# Contracts

This is how 3 people can work on the same site at the same time. Every page is split into 3 parts, and each part has 1 owner:

| Part | Where | Who | What they give the next person |
|---|---|---|---|
| Data | `includes/repo/*.php` | DB | functions that return arrays (the comment above each function says what it returns) |
| Page | `*.php` in the root, `admin/*.php`, `actions/**/*.php` | BE | the variables listed below, passed to `render()` |
| View | `views/**/*.php`, `assets/` | FE | HTML that only uses those variables, and forms with the fields listed below |

**Rule:** build against this file, not against what the others have finished. If you need to change something here (rename a variable, add a field), tell Ezekiel first, then update this file and `dev/fixtures.php` in the same pull request.

Fake data for every view is in [`dev/fixtures.php`](../dev/fixtures.php). FE can preview any view at `http://localhost/MimiGuru/dev/preview.php`.

## How a page looks

```php
<?php
require __DIR__ . '/includes/bootstrap.php';   // always first
$user = require_login();                        // or require_admin(), or nothing for public pages
if (is_post()) {                                 // forms that can have errors post back to the same page
    verify_csrf();
    $errors = validate($_POST, [...]);
    if (!$errors) { /* call the repo function */ flash('success', '...'); redirect('...'); }
}
render('folder/view', [/* the variables listed for this view */]);
```

- Forms that show errors under fields (login, register, checkout, profile, product form, categories) **post back to their own page** and show the form again with `$errors` and `$old`.
- Quick actions (add to cart, change status, delete) **post to `actions/`** and redirect back with a flash message. If the request asks for JSON (`postForm()` in `app.js` does), they answer JSON instead.
- Every view also gets `$title`.
- The main layout doesn't put a `.container` around `$content` (so the home hero can be full width). Wrap your view in `<div class="container">` yourself.
- Login and register are pop-ups in the layout for guests, and the same cards show on `/login` and `/register` (`views/auth/_login_card.php`, `_register_card.php`).
- Pages that aren't built yet show a "not built yet" placeholder. Replace the whole file when you do that ticket.

## Pages

| URL | Page file | View | Who can open it |
|---|---|---|---|
| `/` | `index.php` | `home` | anyone |
| `/products` | `products.php` (done) | `products/index` (done) | anyone |
| `/products/{id}` | `product.php?id=` (done) | `products/show` (done) | anyone |
| `/cart` | `cart.php` (done) | `cart` (done) | anyone |
| `/checkout` | `checkout.php` (done) | `checkout` (done), `checkout_done` after ordering (`?placed=ID`) | logged in |
| `/orders` | `orders.php` (done) | `orders/index` (done) | logged in |
| `/profile` | `profile.php` (done) | `profile` (done) | logged in |
| `/login` | `login.php` (done) | `auth/login` (done) | guests |
| `/register` | `register.php` (done) | `auth/register` (done) | guests |
| `/logout` (POST) | `logout.php` (done) | none | logged in |
| `/admin/` | `admin/index.php` (done) | `admin/dashboard` (done) | admin |
| `/admin/orders` | `admin/orders.php` (done) | `admin/orders` (done) | admin |
| `/admin/inventory` | `admin/inventory.php` (done) | `admin/inventory` (done, has the Add/Edit Product pop-up) | admin |
| `/admin/inventory/new` | `admin/product_form.php` (done) | POST only. With mistakes it shows `admin/inventory` again with the pop-up open | admin |
| `/admin/inventory/{id}/edit` | `admin/product_form.php?id=` (done) | same as above | admin |
| `/admin/categories` | `admin/categories.php` (done) | `admin/categories` (done) | admin |
| `/admin/customers` | `admin/customers.php` (done) | `admin/customers` (done) | admin |
| `/admin/sales` | `admin/sales.php` (done) | `admin/sales` (done) | admin |
| `/health.php` | done | JSON | anyone (no passwords shown) |

Always make links with `url()`: `<a href="<?= url('products/' . $p['id']) ?>">`. Never type `/MimiGuru/` yourself, the live site doesn't have that folder.

New clean URL? Add a rule for it in `.htaccess`.

## What each view gets

What a **product**, **cart line**, **order** and **address** look like is written at the top of `includes/repo/catalog.php`, `cart.php`, `orders.php` and `addresses.php`.

| View | Variables |
|---|---|
| `home` | `$bestSellers` products |
| `products/index` | `$products` products, `$categories` [{id, name}], `$filters` {q, category_id, sort} |
| `products/show` | `$product` product |
| `cart` | `$items` cart lines, `$total` string, `$isGuest` bool |
| `checkout` | `$items` cart lines, `$total`, `$mode` `'cart'` or `'buy_now'`, `$addresses`, `$user`, `$paymentQr` {url, fixed_amount}, `$pickupAddress` (`config('PICKUP_ADDRESS')`), `$errors` (new address fields are `new_address.street` etc), `$old` {fulfillment, payment_method, address_id, payment_ref, delivery_notes, new_address {...}, save_address} |
| `checkout_done` | `$order` with `items`, `$paymentQr` |
| `orders/index` | `$orders` orders, each with `items` (also has `image_url`) and `actions` (from `order_next_statuses($o, 'customer')`), `$facebookUrl` (`config('SOCIALS')['Facebook']`) |
| `profile` | `$user`, `$addresses`, `$tab` (`info`/`address`/`payment`/`password`), `$editing` bool, `$errors`, `$old` |
| `admin/dashboard` | `$admin`, `$stats` {sales_this_month, pending_count, to_fulfil_count, low_stock_count, total_orders, total_products, total_sales, unpaid_count}, `$statusCounts` [status => n], `$orders` 5 newest with customer info, `$weeks` [1..5 => total] this month |
| `admin/orders` | `$orders` with customer info, `items`, `payment_status` and `actions` (from `order_next_statuses($o, 'admin')`), `$statusFilter`, `$paymentFilter` (`'unpaid'`, `'refund_due'` or null), `$openId`, `$counts` [status => n], `$unpaidCount`, `$refundDueCount` |
| `admin/inventory` | `$products` (v_inventory, archived ones too), `$categories`, `$q`, `$form` {open, product (null = adding), errors, old} |
| `admin/categories` | `$categories` [{id, name, product_count}], `$errors` (plus `_id` = the row the error is for), `$old` |
| `admin/customers` | `$customers` [{id, username, first_name, last_name, email, contact_number, is_active, created_at, order_count, total_spent}], `$q` |
| `admin/sales` | `$days` [{day, order_count, total}] 30 rows, oldest first, `$totalEarned`, `$orderCount`, `$topProducts` [{product_id, product_name, qty_sold}] |

Status text: `order_status_label($o['status'])`. Button text: `order_action_label($to, 'admin' or 'customer')`. Prices: `money()` (`money_short()` drops the centavos for the big admin numbers). Dates: `nice_date()`. Everything else: `e()`.

## Forms

Every POST form needs `<?= csrf_field() ?>`.

| Form | Posts to | Fields |
|---|---|---|
| Add to cart | `actions/cart_add.php` | `product_id`, `qty`, `buyer_note` |
| Buy Now | `actions/buy_now.php` | `product_id`, `qty`, `buyer_note` (saves `$_SESSION['buy_now']`, goes to `/checkout?mode=buy_now`) |
| Change qty | `actions/cart_update.php` | `product_id`, `qty` (JSON back: `{ok, qty, line_total, total, cart_count}`) |
| Remove from cart | `actions/cart_remove.php` | `product_id`, `back` (`checkout` = go back to checkout) |
| Place order | `/checkout` | `mode`, `qty` (buy now only), `fulfillment` (pickup/delivery), `address_id` (or `new`) + `new_address[recipient_name, phone, street, barangay, city, province, postal_code]`, `save_address`, `delivery_notes`, `payment_method` (ewallet/cash_pickup), `payment_ref` |
| Order Received | `actions/order_received.php` | `order_id` |
| Cancel order | `actions/order_cancel.php` | `order_id` |
| Edit profile | `/profile` | `op=profile`, `first_name`, `last_name`, `email`, `contact_number` |
| Change password | `/profile?tab=password` | `op=password`, `current_password`, `password`, `password_confirm` |
| Delete account | `actions/account_delete.php` | none (turns the account off, the shop can turn it back on) |
| Save address | `actions/address_save.php` | `id` (empty = new), `label`, `recipient_name`, `phone`, `street`, `barangay`, `city`, `province`, `postal_code`, `is_default` |
| Delete address | `actions/address_delete.php` | `id` |
| Set default address | `actions/address_default.php` | `id` |
| Change order status | `actions/admin/order_status.php` | `order_id`, `from`, `to`, `back` |
| Mark paid / unpaid / refunded | `actions/admin/order_payment.php` | `order_id`, `from`, `to` (one of `order_payment_moves($o)`), `back` |
| Add/edit product | `/admin/inventory/new` or `/admin/inventory/{id}/edit` (needs `enctype="multipart/form-data"`) | `category_id`, `name`, `description`, `price`, `stock`, file `image` (no Supabase keys on your laptop = saved in `assets/uploads/`) |
| Archive/delete product | `actions/admin/product_delete.php` | `id` (archives if it has orders, deletes if not) |
| Unarchive product | `actions/admin/product_restore.php` | `id` |
| Categories | `/admin/categories` | `op` (create/rename/delete), `id`, `name` |
| Activate/deactivate customer | `actions/admin/customer_toggle.php` | `id` |

## Rules (BE checks them, the database double checks)

1. **Prices come from the database**, never from the form.
2. **Stock** goes down inside `order_place()`. Not enough stock → `OutOfStockException` → back to checkout with "Only N left of X".
3. **Cash on Pickup** only for pickup. **Delivery** needs an address. **E-wallet** needs a reference number.
4. **Payment QR** (`$paymentQr`): there's only 1, the shop's InstaPay QR (GCash, Maya and most bank apps can scan it).
   - Always `['url' => store_qr_url(), 'fixed_amount' => false]`, with "Send exactly ₱{total}" next to it. The buyer types the amount.
   - The owner has no business account, so there are **no per-product QRs**. `products.qr_image_url` and the product form's `qr_image` stay in the database but aren't used.
   - The buyer types the reference number from their receipt (`payment_ref`). The owner checks it against their e-wallet by hand.
   - Orders have `payment_status` (unpaid/paid/refunded, from `sql/10_admin.sql` and `11_states.sql`). New orders start unpaid. The owner presses "mark paid" on `/admin/orders` after checking. Cash on Pickup turns paid by itself when the order is picked up (completed). A paid order that gets cancelled shows "refund due" until the owner marks it refunded.
5. **Status changes** only go through `order_can_transition()`, then `order_set_status($id, $from, $to, $actorId, $role)`. That one says no if someone else changed the order first. Payment goes through `order_set_payment($id, $from, $to)`. All the allowed moves live in `includes/states.php`, see `docs/STATES.md`.
6. **Only your own stuff:** customer queries always use the logged-in user's id. Never trust an id from the form by itself.
7. **Archive, don't delete,** products that are in any order.
8. **Buyer's note** is per product (product page and cart). **Delivery notes** are per order.

## Small stuff the JS and tests rely on

- Flash messages print as toasts from `views/_flashes.php`. `flash('success'|'error'|'info', '...')` like before.
- `actions/cart_add.php` answers JSON when the request asks for it (`Accept: application/json`): `{ok, message, in_cart, cart_count}`, or 409 `{ok: false, error}` when it's sold out. Without it, it redirects like before.
- Forms with `data-ajax-cart` add to cart without leaving the page. Every POST button gets `data-state="busy"` while it sends, so double clicks don't place 2 orders.
- Things that have a state print it as `data-state` (order cards, admin order rows, product cards, stock notes, toasts). Tests and CSS can look for that instead of the text.
- Any page can pass `'description' => '...'` to `render()` for its google/facebook blurb (about 160 characters). Leave it out and the layout uses the shop blurb. The link preview image is `assets/img/icons/og-image.jpg`.
- Brand pictures are `.webp` (about 85% smaller). The original `.png` files stay in `assets/img/brand/` so the designers can edit them. Made a new one? Export a `.webp` too and give the `<img>` its `width` and `height`.
- Login: 5 wrong passwords for one username from the same IP (or 20 for any usernames from one IP) locks login there for 15 minutes. Rows live in `login_attempts` (`sql/12_login_attempts.sql`), functions in `includes/repo/login_attempts.php`. A good login clears them. Testing and locked yourself out? `DELETE FROM login_attempts;`
- Product photo upload: `app.js` shrinks photos over 1.5 MB or bigger than 1600px into a JPG before sending (server limit is still 2 MB). Nothing else changes, the form posts the same `image` field.

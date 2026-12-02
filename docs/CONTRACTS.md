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
| `/checkout` | `checkout.php` | `checkout` | logged in |
| `/orders` | `orders.php` (done) | `orders/index` (done) | logged in |
| `/profile` | `profile.php` (done) | `profile` (done) | logged in |
| `/login` | `login.php` (done) | `auth/login` (done) | guests |
| `/register` | `register.php` (done) | `auth/register` (done) | guests |
| `/logout` (POST) | `logout.php` (done) | none | logged in |
| `/admin/` | `admin/index.php` | `admin/dashboard` | admin |
| `/admin/inventory` | `admin/inventory.php` | `admin/inventory` | admin |
| `/admin/inventory/new` | `admin/product_form.php` | `admin/product_form` | admin |
| `/admin/inventory/{id}/edit` | `admin/product_form.php?id=` | `admin/product_form` | admin |
| `/admin/categories` | `admin/categories.php` | `admin/categories` | admin |
| `/admin/customers` | `admin/customers.php` | `admin/customers` | admin |
| `/admin/sales` | `admin/sales.php` | `admin/sales` | admin |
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
| `checkout` | `$items` cart lines, `$total`, `$mode` `'cart'` or `'buy_now'`, `$addresses`, `$user`, `$paymentQr` {url, fixed_amount}, `$errors`, `$old` |
| `orders/index` | `$orders` orders, each with `items` (also has `image_url`) and `actions` (from `order_next_statuses($o, 'customer')`), `$facebookUrl` (`config('SOCIALS')['Facebook']`) |
| `profile` | `$user`, `$addresses`, `$tab` (`info`/`address`/`payment`/`password`), `$editing` bool, `$errors`, `$old` |
| `admin/dashboard` | `$admin`, `$stats` {sales_this_month, pending_count, to_fulfil_count, low_stock_count}, `$orders` with customer info, `items` and `actions`, `$statusFilter` |
| `admin/inventory` | `$products` (archived ones too) |
| `admin/product_form` | `$product` (null when adding), `$categories`, `$errors`, `$old` |
| `admin/categories` | `$categories` [{id, name, product_count}], `$errors` |
| `admin/customers` | `$customers` [{id, username, first_name, last_name, email, contact_number, is_active, created_at, order_count, total_spent}] |
| `admin/sales` | `$days` [{day, order_count, total}] 30 rows, oldest first, `$totalEarned`, `$orderCount` |

Status text: `order_status_label($o['status'])`. Button text: `order_action_label($to, 'admin' or 'customer')`. Prices: `money()`. Dates: `nice_date()`. Everything else: `e()`.

## Forms

Every POST form needs `<?= csrf_field() ?>`.

| Form | Posts to | Fields |
|---|---|---|
| Add to cart | `actions/cart_add.php` | `product_id`, `qty`, `buyer_note` |
| Buy Now | `actions/buy_now.php` | `product_id`, `qty`, `buyer_note` (saves `$_SESSION['buy_now']`, goes to `/checkout?mode=buy_now`) |
| Change qty | `actions/cart_update.php` | `product_id`, `qty` (JSON back: `{ok, qty, line_total, total, cart_count}`) |
| Remove from cart | `actions/cart_remove.php` | `product_id` |
| Place order | `/checkout` | `mode`, `fulfillment` (pickup/delivery), `address_id` or `new_address[...]`, `delivery_notes`, `payment_method` (ewallet/cash_pickup), `payment_ref` |
| Order Received | `actions/order_received.php` | `order_id` |
| Cancel order | `actions/order_cancel.php` | `order_id` |
| Edit profile | `/profile` | `op=profile`, `first_name`, `last_name`, `email`, `contact_number` |
| Change password | `/profile?tab=password` | `op=password`, `current_password`, `password`, `password_confirm` |
| Delete account | `actions/account_delete.php` | none (turns the account off, the shop can turn it back on) |
| Save address | `actions/address_save.php` | `id` (empty = new), `label`, `recipient_name`, `phone`, `street`, `barangay`, `city`, `province`, `postal_code`, `is_default` |
| Delete address | `actions/address_delete.php` | `id` |
| Set default address | `actions/address_default.php` | `id` |
| Change order status | `actions/admin/order_status.php` | `order_id`, `to` |
| Add/edit product | `/admin/inventory/new` or `/admin/inventory/{id}/edit` (needs `enctype="multipart/form-data"`) | `category_id`, `name`, `description`, `price`, `stock`, file `image`, file `qr_image` |
| Archive/delete product | `actions/admin/product_delete.php` | `id` (archives if it has orders, deletes if not) |
| Unarchive product | `actions/admin/product_restore.php` | `id` |
| Categories | `/admin/categories` | `op` (create/rename/delete), `id`, `name` |
| Activate/deactivate customer | `actions/admin/customer_toggle.php` | `id` |

## Rules (BE checks them, the database double checks)

1. **Prices come from the database**, never from the form.
2. **Stock** goes down inside `order_place()`. Not enough stock → `OutOfStockException` → back to checkout with "Only N left of X".
3. **Cash on Pickup** only for pickup. **Delivery** needs an address. **E-wallet** needs a reference number.
4. **Which QR to show** (`$paymentQr`):
   - 1 product, qty 1, and it has a `qr_image_url` → show that product's QR (`fixed_amount: true`)
   - anything else → show `STORE_QR_URL` with "Send exactly ₱{total}" (`fixed_amount: false`)
   - changing a price without uploading a new QR removes the old QR, so it never charges the old price
5. **Status changes** only go through `order_can_transition()`, then `order_set_status()`. That one says no if someone else changed the order first.
6. **Only your own stuff:** customer queries always use the logged-in user's id. Never trust an id from the form by itself.
7. **Archive, don't delete,** products that are in any order.
8. **Buyer's note** is per product (product page and cart). **Delivery notes** are per order.

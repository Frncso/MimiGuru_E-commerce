# Contracts

This is how three people build one site at the same time without waiting on each other. Every page is split into three files, each with one owner:

| Layer | Lives in | Owner | Gives the next layer |
|---|---|---|---|
| Data | `includes/repo/*.php` | Database dev | Functions that return arrays. The docblock on each function is the contract. |
| Controller | `*.php` in the root, `admin/*.php`, `actions/**/*.php` | Back-end dev | The variables listed below, passed to `render()` |
| View | `views/**/*.php`, `assets/` | Front-end dev | HTML that uses only those variables, and forms that post the fields listed below |

**The rule:** code against the contract, not against each other's progress. If you need to change a contract (rename a variable, add a field), tell the lead first, then update this file and `dev/fixtures.php` in the same pull request.

Sample values for every shape below are in [`dev/fixtures.php`](../dev/fixtures.php). Front-end can preview any view with them at `http://localhost/MimiGuru/dev/preview.php`.

## Page pattern

```php
<?php
require __DIR__ . '/includes/bootstrap.php';   // 1. always first
$user = require_login();                        // 2. guard (or require_admin())
if (is_post()) {                                 // 3. forms that can fail post back to their own page
    verify_csrf();
    $errors = validate($_POST, [...]);
    if (!$errors) { /* call repo */ flash('success', '...'); redirect('...'); }
}
render('folder/view', [/* exactly the variables listed for this view */]);  // 4.
```

- Forms that can show field errors (login, register, checkout, profile, product form, categories) **post to their own page** and re-render with `$errors` and `$old`.
- Quick actions (add to cart, change status, delete) **post to `actions/`** and redirect back with a flash message. If the request sends `Accept: application/json` (the `postForm()` helper in `app.js` does), they answer JSON instead.
- Every view also receives `$title`.

## Routes

| URL | Controller | View | Access |
|---|---|---|---|
| `/` | `index.php` | `home` | anyone |
| `/products` | `products.php` | `products/index` | anyone |
| `/products/{id}` | `product.php?id=` | `products/show` | anyone |
| `/cart` | `cart.php` | `cart` | anyone |
| `/checkout` | `checkout.php` | `checkout` | logged in |
| `/orders` | `orders.php` | `orders/index` | logged in |
| `/profile` | `profile.php` | `profile` | logged in |
| `/login` | `login.php` ✅ built | `auth/login` ✅ | guests |
| `/register` | `register.php` ✅ built | `auth/register` ✅ | guests |
| `/logout` (POST) | `logout.php` ✅ built | — | logged in |
| `/admin/` | `admin/index.php` | `admin/dashboard` | admin |
| `/admin/inventory` | `admin/inventory.php` | `admin/inventory` | admin |
| `/admin/inventory/new` | `admin/product_form.php` | `admin/product_form` | admin |
| `/admin/inventory/{id}/edit` | `admin/product_form.php?id=` | `admin/product_form` | admin |
| `/admin/categories` | `admin/categories.php` | `admin/categories` | admin |
| `/admin/customers` | `admin/customers.php` | `admin/customers` | admin |
| `/admin/sales` | `admin/sales.php` | `admin/sales` | admin |
| `/health.php` | ✅ built | JSON | anyone (no secrets) |

Links in views always go through `url()`: `<a href="<?= url('products/' . $p['id']) ?>">`. Never hard-code `/MimiGuru/`.

## View variables

Shapes: **product**, **cart line**, **order** and **address** rows are defined in the docblocks at the top of `includes/repo/catalog.php`, `cart.php`, `orders.php` and `addresses.php`.

| View | Variables |
|---|---|
| `home` | `$bestSellers` product[] |
| `products/index` | `$products` product[], `$categories` [{id, name}], `$filters` {q, category_id, sort} |
| `products/show` | `$product` product |
| `cart` | `$items` cart line[], `$total` string, `$isGuest` bool |
| `checkout` | `$items` cart line[], `$total`, `$mode` `'cart'`\|`'buy_now'`, `$addresses` address[], `$user`, `$paymentQr` {url, fixed_amount bool}, `$errors`, `$old` |
| `orders/index` | `$orders` order[] each with `items` and `actions` (statuses the buyer may set: from `order_next_statuses($o, 'customer')`), `$facebookUrl` |
| `profile` | `$user`, `$addresses` address[], `$errors`, `$old` |
| `admin/dashboard` | `$admin`, `$stats` {sales_this_month, pending_count, to_fulfil_count, low_stock_count}, `$orders` order[] with customer fields, `items`, `actions`, `$statusFilter` string\|null |
| `admin/inventory` | `$products` product[] (archived included) |
| `admin/product_form` | `$product` product\|null (null = new), `$categories`, `$errors`, `$old` |
| `admin/categories` | `$categories` [{id, name, product_count}], `$errors` |
| `admin/customers` | `$customers` [{id, username, first_name, last_name, email, contact_number, is_active, created_at, order_count, total_spent}] |
| `admin/sales` | `$days` [{day, order_count, total}] ×30 oldest first, `$totalEarned`, `$orderCount` |

Show statuses with `order_status_label($o['status'])` and buttons with `order_action_label($to, 'admin'|'customer')`. Prices with `money()`, dates with `nice_date()`, every other value with `e()`.

## Forms and actions

All POST forms include `<?= csrf_field() ?>`.

| Form | Posts to | Fields |
|---|---|---|
| Add to cart (product page) | `actions/cart_add.php` | `product_id`, `qty`, `buyer_note` |
| Buy Now (product page) | `actions/buy_now.php` | `product_id`, `qty`, `buyer_note` → stores `$_SESSION['buy_now']`, redirects to `/checkout?mode=buy_now` |
| Change qty (cart) | `actions/cart_update.php` | `product_id`, `qty` → JSON `{ok, qty, line_total, total, cart_count}` |
| Remove line (cart) | `actions/cart_remove.php` | `product_id` |
| Place order | `/checkout` (own page) | `mode`, `fulfillment` pickup\|delivery, `address_id` or `new_address[...]` (address fields), `delivery_notes`, `payment_method` ewallet\|cash_pickup, `payment_ref` |
| Order Received | `actions/order_received.php` | `order_id` |
| Cancel order (buyer) | `actions/order_cancel.php` | `order_id` |
| Edit profile | `/profile` (own page) | `first_name`, `last_name`, `email`, `contact_number` |
| Save address | `actions/address_save.php` | `id` (empty = new), `label`, `recipient_name`, `phone`, `street`, `barangay`, `city`, `province`, `postal_code`, `is_default` |
| Delete address | `actions/address_delete.php` | `id` |
| Change order status | `actions/admin/order_status.php` | `order_id`, `to` |
| Product add/edit | `/admin/inventory/new`, `/admin/inventory/{id}/edit` (own page, `enctype="multipart/form-data"`) | `category_id`, `name`, `description`, `price`, `stock`, file `image`, file `qr_image` |
| Archive or delete product | `actions/admin/product_delete.php` | `id` (archives if it has orders, deletes otherwise) |
| Restore archived product | `actions/admin/product_restore.php` | `id` |
| Categories | `/admin/categories` (own page) | `op` create\|rename\|delete, `id`, `name` |
| Activate or deactivate customer | `actions/admin/customer_toggle.php` | `id` |

## Business rules (back-end enforces, database double-checks)

1. **Prices come from the database.** Checkout never reads a price from the form.
2. **Stock** is deducted inside `order_place()` in one transaction. Out of stock → `OutOfStockException` → back to checkout with "Only N left of X".
3. **Cash on Pickup** only with Pickup. **Delivery** requires an address. **E-wallet** requires a reference number (6–30 digits and spaces).
4. **Payment QR at checkout** (`$paymentQr`):
   - exactly one product, qty 1, and that product has `qr_image_url` → show that QR (`fixed_amount: true`)
   - anything else → show `STORE_QR_URL` with "Send exactly ₱{total}" (`fixed_amount: false`)
   - Editing a product's price without uploading a new QR clears `qr_image_url`, so an old QR never charges an old price.
5. **Status changes** only through `order_can_transition()`, then `order_set_status()`, which refuses if someone else changed it first.
6. **Ownership:** every customer query passes the logged-in user's id. `/orders`, addresses and order actions never trust an id from the form alone.
7. **Archive, don't delete,** any product that appears in an order.
8. **Buyer notes** are per product (on the product page and cart line); **delivery notes** are per order.

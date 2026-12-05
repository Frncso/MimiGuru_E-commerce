# SQL

Based on Jiro's MySQL design and ERD, ported to Postgres for Supabase and matched to the names our PHP already uses.

Run these in the Supabase SQL Editor, in order:

| File | What's in it |
|---|---|
| `01_schema.sql` | The 8 tables, check rules and indexes. **Deletes all data if you run it again.** |
| `02_triggers.sql` | Rules the database checks by itself |
| `03_views.sql` | Ready-made reads |
| `04_functions.sql` | Our stored procedures |
| `05_security.sql` | Locks Supabase's public API out of everything |
| `06_storage.sql` | Image buckets |
| `07_cron.sql` | Auto-complete every hour (turn on pg_cron first) |
| `08_seed.sql` | Demo accounts, products and 3 sample orders |
| `09_test_data.sql` | **Local only.** More products, 6 test customers, an order in every status for `demo_buyer`, and about 45 past orders |
| `10_admin.sql` | Dec 4: payment status (unpaid/paid) on orders, the new dashboard numbers, top products for the sales report. Safe to run more than once |
| `11_states.sql` | Dec 5: `refunded` payment, the database checks payment moves too, and the `app_sessions` table for logins on Vercel. Safe to run more than once |
| `12_login_attempts.sql` | Dec 5: wrong-password log so login slows down password guessing. Safe to run more than once |

Supabase already has 01 to 08, 10 and 11. Don't run 01 to 08 there again, 01 wipes the data. 09 is for laptops only.
**Supabase still needs 10:** paste `10_admin.sql` in the SQL Editor once (it doesn't touch existing data, except marking old completed orders as paid).

## On your own laptop

`local_setup.sql` runs 01 to 05, 08, 09 and 10 in one go (06 and 07 only work on Supabase). Or run `dev/setup-local-db.ps1`, which does it all and writes your `config.local.php` too. Full steps in [docs/SETUP.md](../docs/SETUP.md), option A.

```powershell
createdb -U postgres mimiguru
psql -U postgres -d mimiguru -f sql/local_setup.sql
```

Run the second line again any time to reset your local copy.

## Triggers

- `updated_at` stays current on users, addresses and products
- Emails are saved in lowercase, bad emails are blocked
- Changing a price clears the old QR (it has the old amount in it)
- Archiving a product takes it out of every cart
- `line_total` is always `unit_price * qty`
- New orders always start as `pending`, pickup orders drop the address
- Only allowed status changes go through (pending → preparing → ready_for_pickup / out_for_delivery → completed, and cancelled from any of those)
- Every status change is logged in `order_status_log`, cancelled orders put the stock back

## Views

`v_products`, `v_best_sellers`, `v_cart_lines`, `v_orders_admin`, `v_inventory`, `v_dashboard_stats`, `v_sales_30_days` (always 30 rows), `v_customers`, `v_order_history`

## Functions (stored procedures)

| Function | Used by |
|---|---|
| `product_search(q, category_id, sort)` | `products_list()` |
| `products_best_sellers(limit)` | `products_best_sellers()` |
| `category_delete(id)`, `product_delete(id)` | return false when something still uses it |
| `cart_add(user_id, product_id, qty, note)`, `cart_set_qty(user_id, product_id, qty)` | cart repo |
| `order_place(user_id, fulfillment, payment_method, payment_ref, recipient_name, phone, address_text, delivery_notes, lines_json, clear_cart)` | checkout, cart and buy now |
| `order_set_status(order_id, from, to, actor_id, role)` | admin buttons, cancel, order received |
| `auto_complete_orders()` | pg_cron + the PHP backup |
| `address_save(...)`, `address_delete(id, user_id)` | address book |
| `customer_set_active(id, active)` | admin customers page |

Simple single-table things (categories_all, users_create, product_create...) stay as normal queries in `includes/repo/`.

## Errors

Functions raise errors with these codes. In PHP it's `$e->errorInfo[0]` on the `PDOException`:

| Code | Meaning | What to do |
|---|---|---|
| `MG001` | Not enough stock | DETAIL is JSON `{"product_name", "available"}`, throw `OutOfStockException` |
| `MG002` | Status change not allowed | Flash the message |
| `MG003` | Bad input | Flash the message, it's already readable |
| `MG004` | Not found / not yours | Treat as 404 |

## What changed from Jiro's version

- **Names:** column names match our PHP (`id`, `name`, `stock`, `qty`, `buyer_note`, lowercase statuses).
- **Added:**
  - `cancelled` status, with restocking.
  - The admin can complete pickup orders.
  - Buy now.
  - Payment rules: cash only for pickup, e-wallet needs a reference number.
  - Per-product QR (`qr_image_url`).
  - `users.is_active` for deactivating customers.
  - The "Best selling" sort.
  - A 30-day sales report that fills empty days.
- **Removed (outside our scope):** `reviews`, `badge`, `categories.description`.
- **Simplified:** the `payments` and `payment_methods` tables. There are only 2 payment methods, so they're columns on `orders`.
- **Ported to Postgres:**
  - Identity columns, `boolean`, `timestamptz` and check constraints instead of ENUMs.
  - `RAISE EXCEPTION` instead of `SIGNAL`, and functions instead of procedures.
  - pg_cron instead of MySQL events.
  - Row level security turned on.

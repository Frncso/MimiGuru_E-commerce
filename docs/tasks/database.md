# Database tasks (Christian + Ronel)

Split the tickets between you two and write your name next to the one you take, so nobody does the same one twice.

12 tickets, around 29 hours total. Tick the boxes as you go.
If something you need isn't done yet, message the person who owns it instead of waiting quietly.

> **Dec 4 update:** DB-03 to DB-11 are already done in the repo (all the repo functions, plus the categories and customers pages). New file `sql/10_admin.sql` adds the paid/unpaid payment status: **run it once in the Supabase SQL Editor** (part of DB-01). Left for you: DB-01, DB-02 (optional) and DB-12.

| Ticket | Day | Hours | Waiting on |
|---|---|---|---|
| [DB-01](#db-01) Set up Supabase and run the SQL | Mon Nov 30 | 3 | - |
| [DB-02](#db-02) Upload the QR images | Mon Nov 30 | 1 | DB-01 |
| [DB-03](#db-03) Catalog functions | Tue Dec 1 | 3 | DB-01 |
| [DB-04](#db-04) Cart functions | Tue Dec 1 | 2 | DB-01 |
| [DB-05](#db-05) order_place() transaction | Wed Dec 2 | 3 | DB-03, DB-04 |
| [DB-06](#db-06) Addresses and profile update | Wed Dec 2 | 2 | DB-01 |
| [DB-07](#db-07) Order reads and status changes | Thu Dec 3 | 4 | DB-05 |
| [DB-08](#db-08) Dashboard and sales queries | Fri Dec 4 | 2 | DB-07 |
| [DB-09](#db-09) Admin product and category functions | Fri Dec 4 | 3 | DB-03 |
| [DB-10](#db-10) Customer functions | Fri Dec 4 | 1 | DB-07 |
| [DB-11](#db-11) Take over 2 admin pages (if free) | Sat Dec 5 | 3 | DB-09, DB-10 |
| [DB-12](#db-12) DB export and final ERD | Sun Dec 6 | 2 | DB-11 |

---

## DB-01
**Set up Supabase and run the SQL**

- **When:** Mon Nov 30
- **Hours (rough):** 3
- **Files:** `sql/01_schema.sql ... 08_seed.sql`
- **Others waiting on this:** DB-02 (Upload the QR images), DB-03 (Catalog functions), DB-04 (Cart functions), DB-06 (Addresses and profile update), BE-01 (Repo, Render, and credentials)

**To do**

- [ ] Make the Supabase project (region: Singapore), invite Ezekiel
- [ ] Run 01 to 08 in the SQL Editor, in order (06 needs Storage, 07 needs pg_cron turned on)
- [ ] Read sql/README.md: most repo functions are now 1 line that calls a SQL function or view
- [ ] Set up your own local copy too (docs/SETUP.md, option A) so you can test without touching Supabase
- [ ] Send Ezekiel the connection info by DM (not the GC)

**Done when:** health.php says database ok and tables 8, and the demo accounts can log in

---

## DB-02
**Upload the QR images**

- **When:** Mon Nov 30
- **Hours (rough):** 1
- **Files:** `Supabase Storage: payment-qr bucket`
- **Needs first:** DB-01 (Set up Supabase and run the SQL)

**To do**

- [x] ~~Get the QR images from the owner~~ Done: there's only 1 store QR (InstaPay, no fixed amount). It's in the repo as `assets/img/payment/store-qr.png`
- [x] ~~Upload product QRs~~ Not needed: the owner can't make a QR per product
- [ ] (optional) Upload the store QR to payment-qr/store/ and send Ezekiel the link for STORE_QR_URL. Empty uses the file in the repo

**Done when:** `store_qr_url()` shows the store QR (already true with the file in the repo)

---

## DB-03
**Catalog functions**

- **When:** Tue Dec 1
- **Hours (rough):** 3
- **Files:** `includes/repo/catalog.php`
- **Needs first:** DB-01 (Set up Supabase and run the SQL)
- **Others waiting on this:** DB-05 (order_place() transaction), DB-09 (Admin product and category functions), BE-02 (Catalog pages)

**To do**

- [ ] categories_all, products_find, products_find_many
- [ ] products_list: search with ILIKE, category filter, the 4 sorts
- [ ] products_best_sellers: most sold in completed orders, newest if no sales yet
- [ ] Push by lunch, Ezekiel needs it the same day

**Done when:** filters work with the seed data and archived products never show up

---

## DB-04
**Cart functions**

- **When:** Tue Dec 1
- **Hours (rough):** 2
- **Files:** `includes/repo/cart.php`
- **Needs first:** DB-01 (Set up Supabase and run the SQL)
- **Others waiting on this:** DB-05 (order_place() transaction), BE-03 (Cart actions and cart page)

**To do**

- [ ] cart_items (join products), cart_count
- [ ] cart_add: INSERT ... ON CONFLICT DO UPDATE, cap qty at stock with LEAST()
- [ ] cart_set_qty, cart_remove, cart_clear

**Done when:** adding the same product twice adds up, and qty never goes over the stock

---

## DB-05
**order_place() transaction**

- **When:** Wed Dec 2
- **Hours (rough):** 3
- **Files:** `includes/repo/orders.php`
- **Needs first:** DB-03 (Catalog functions); DB-04 (Cart functions)
- **Others waiting on this:** DB-07 (Order reads and status changes), BE-04 (Checkout)

**To do**

- [ ] Follow the steps in the comment above order_place()
- [ ] Wrap everything in db_transaction()
- [ ] Prices and names come from the products table, not from $lines

**Done when:** ordering more than the stock throws OutOfStockException and nothing gets saved

---

## DB-06
**Addresses and profile update**

- **When:** Wed Dec 2
- **Hours (rough):** 2
- **Files:** `includes/repo/addresses.php`, `includes/repo/users.php`
- **Needs first:** DB-01 (Set up Supabase and run the SQL)
- **Others waiting on this:** BE-04 (Checkout), BE-06 (Profile and address book)

**To do**

- [ ] addresses_for_user, address_find, address_save, address_delete
- [ ] address_save: when is_default is true, unset the other defaults
- [ ] users_update_profile (save email in lowercase)

**Done when:** each user has at most 1 default address, and nobody can touch someone else's address

---

## DB-07
**Order reads and status changes**

- **When:** Thu Dec 3
- **Hours (rough):** 4
- **Files:** `includes/repo/orders.php`
- **Needs first:** DB-05 (order_place() transaction)
- **Others waiting on this:** DB-08 (Dashboard and sales queries), DB-10 (Customer functions), BE-05 (My Orders, received and cancel), BE-07 (Admin dashboard and status buttons)

**To do**

- [ ] orders_for_user, order_find_for_user, order_find, orders_admin_list (with items)
- [ ] order_set_status: UPDATE ... WHERE status = :from, log it, restock if cancelled
- [ ] orders_auto_complete, order_status_history

**Done when:** cancelling puts the stock back, and double clicking a status button doesn't log it twice

---

## DB-08
**Dashboard and sales queries**

- **When:** Fri Dec 4
- **Hours (rough):** 2
- **Files:** `includes/repo/reports.php`
- **Needs first:** DB-07 (Order reads and status changes)
- **Others waiting on this:** BE-07 (Admin dashboard and status buttons), BE-09 (Categories, customers, sales pages)

**To do**

- [ ] dashboard_stats: the 4 numbers for the cards
- [ ] sales_last_30_days: generate_series + LEFT JOIN so empty days show 0

**Done when:** it always returns 30 rows and the seed's completed order lands on the right day

---

## DB-09
**Admin product and category functions**

- **When:** Fri Dec 4
- **Hours (rough):** 3
- **Files:** `includes/repo/catalog.php`
- **Needs first:** DB-03 (Catalog functions)
- **Others waiting on this:** DB-11 (Take over 2 admin pages (if free)), BE-08 (Inventory and product form), BE-09 (Categories, customers, sales pages)

**To do**

- [ ] products_admin_list, product_create, product_update, product_has_orders
- [ ] product_set_active, product_delete
- [ ] categories_with_counts, category_create, category_rename, category_delete

**Done when:** changing the price without a new QR clears qr_image_url, and a category with products can't be deleted

---

## DB-10
**Customer functions**

- **When:** Fri Dec 4
- **Hours (rough):** 1
- **Files:** `includes/repo/users.php`
- **Needs first:** DB-07 (Order reads and status changes)
- **Others waiting on this:** DB-11 (Take over 2 admin pages (if free)), BE-09 (Categories, customers, sales pages)

**To do**

- [ ] customers_list with order_count and total_spent
- [ ] customer_set_active

**Done when:** a deactivated customer gets logged out and can't log back in

---

## DB-11
**Take over 2 admin pages (if free)**

- **When:** Sat Dec 5
- **Hours (rough):** 3
- **Files:** `admin/categories.php`, `admin/customers.php`, `actions/admin/customer_toggle.php`
- **Needs first:** DB-09 (Admin product and category functions); DB-10 (Customer functions)
- **Others waiting on this:** DB-12 (DB export and final ERD)

**To do**

- [ ] Ask Ezekiel first so we don't both do it
- [ ] Copy the pattern in login.php: guard, validate, save, flash, redirect, render
- [ ] Use the variable names in docs/CONTRACTS.md

**Done when:** both pages work with the views

---

## DB-12
**DB export and final ERD**

- **When:** Sun Dec 6
- **Hours (rough):** 2
- **Files:** `sql/mimiguru_export.sql`
- **Needs first:** DB-11 (Take over 2 admin pages (if free))

**To do**

- [ ] Export the database (Supabase backup or pg_dump)
- [ ] Final ERD image + 1 line per table to Eichii for the docs

**Done when:** the export is in the repo and Eichii has the ERD

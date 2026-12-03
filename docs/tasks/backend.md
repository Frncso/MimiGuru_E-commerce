# Back-end tasks (Ezekiel)

11 tickets, around 37 hours total. Tick the boxes as you go.
If something you need isn't done yet, message the person who owns it instead of waiting quietly.

> **Dec 4 update:** BE-02 to BE-09 are done in the repo: checkout (+ buy now), all admin pages, the orders page with paid/unpaid. Left: BE-01, BE-10 (full test on the live site) and BE-11.

| Ticket | Day | Hours | Waiting on |
|---|---|---|---|
| [BE-01](#be-01) Repo, Render, and credentials | Sun Nov 29 | 3 | DB-01 |
| [BE-02](#be-02) Catalog pages | Tue Dec 1 | 2 | DB-03 |
| [BE-03](#be-03) Cart actions and cart page | Tue Dec 1 | 4 | DB-04 |
| [BE-04](#be-04) Checkout | Wed Dec 2 | 5 | DB-05, DB-06, BE-03 |
| [BE-05](#be-05) My Orders, received and cancel | Thu Dec 3 | 3 | DB-07 |
| [BE-06](#be-06) Profile and address book | Thu Dec 3 | 3 | DB-06 |
| [BE-07](#be-07) Admin dashboard and status buttons | Fri Dec 4 | 3 | DB-07, DB-08 |
| [BE-08](#be-08) Inventory and product form | Fri Dec 4 | 5 | DB-09 |
| [BE-09](#be-09) Categories, customers, sales pages | Sat Dec 5 | 3 | DB-08, DB-09, DB-10 |
| [BE-10](#be-10) Full test on the live site | Sat Dec 5 | 3 | BE-04, BE-05, BE-07, BE-08 |
| [BE-11](#be-11) Feature freeze and final deploy | Sun Dec 6 | 3 | BE-10 |

---

## BE-01
**Repo, Render, and credentials**

- **When:** Sun Nov 29 to Mon Nov 30
- **Hours (rough):** 3
- **Files:** `Dockerfile`, `health.php`, `docs/DEPLOY.md`
- **Needs first:** DB-01 (Set up Supabase and run the SQL)

**To do**

- [ ] Publish the repo (private), add Ronel and Christian
- [ ] Make the Render web service (Docker), add the env vars
- [ ] Send the Supabase info to everyone by DM

**Done when:** the live URL loads and health.php says database ok

---

## BE-02
**Catalog pages**

- **When:** Tue Dec 1
- **Hours (rough):** 2
- **Files:** `index.php`, `products.php`, `product.php`
- **Needs first:** DB-03 (Catalog functions)

**To do**

- [ ] Read and check ?q, ?category, ?sort, then call products_list
- [ ] product.php: abort(404) if the product is not found
- [ ] Home: products_best_sellers(8)

**Done when:** /products?q=bear&sort=price_asc works and /products/999 shows the 404 page

---

## BE-03
**Cart actions and cart page**

- **When:** Tue Dec 1
- **Hours (rough):** 4
- **Files:** `cart.php`, `actions/cart_add.php`, `actions/buy_now.php`, `actions/cart_update.php`, `actions/cart_remove.php`
- **Needs first:** DB-04 (Cart functions)
- **Others waiting on this:** BE-04 (Checkout)

**To do**

- [ ] Guests: guest_cart_*, logged in: cart_*
- [ ] Check the product is active and qty is between 1 and stock
- [ ] cart_update answers JSON when wants_json()
- [ ] buy_now saves $_SESSION['buy_now'] then goes to checkout?mode=buy_now

**Done when:** a guest cart is still there after logging in, and qty never goes over the stock

---

## BE-04
**Checkout**

- **When:** Wed Dec 2
- **Hours (rough):** 5
- **Files:** `checkout.php`
- **Needs first:** DB-05 (order_place() transaction); DB-06 (Addresses and profile update); BE-03 (Cart actions and cart page)
- **Others waiting on this:** BE-10 (Full test on the live site)

**To do**

- [ ] Load items from the cart or from buy_now
- [ ] Check the rules: cash only for pickup, delivery needs an address, e-wallet needs a ref no.
- [ ] Pick the QR: product QR if 1 product x1, else the store QR
- [ ] Call order_place(), catch OutOfStockException, clear the cart, go to /orders

**Done when:** every rule under "Business rules" in docs/CONTRACTS.md works

---

## BE-05
**My Orders, received and cancel**

- **When:** Thu Dec 3
- **Hours (rough):** 3
- **Files:** `orders.php`, `actions/order_received.php`, `actions/order_cancel.php`
- **Needs first:** DB-07 (Order reads and status changes)
- **Others waiting on this:** BE-10 (Full test on the live site)

**To do**

- [ ] orders_for_user + order_next_statuses($o, 'customer') for each order
- [ ] Call orders_auto_complete() at the top as a backup
- [ ] Actions: order_find_for_user, order_can_transition, order_set_status

**Done when:** changing the order id in the form can't cancel someone else's order

---

## BE-06
**Profile and address book**

- **When:** Thu Dec 3
- **Hours (rough):** 3
- **Files:** `profile.php`, `actions/address_save.php`, `actions/address_delete.php`
- **Needs first:** DB-06 (Addresses and profile update)

**To do**

- [ ] Profile form: validate, users_email_taken($email, $user['id'])
- [ ] Address form: required fields, ph_mobile for the phone

**Done when:** the duplicate email check works, and you can't use someone else's email

---

## BE-07
**Admin dashboard and status buttons**

- **When:** Fri Dec 4
- **Hours (rough):** 3
- **Files:** `admin/index.php`, `actions/admin/order_status.php`
- **Needs first:** DB-07 (Order reads and status changes); DB-08 (Dashboard and sales queries)
- **Others waiting on this:** BE-10 (Full test on the live site)

**To do**

- [ ] dashboard_stats, orders_admin_list($status), actions for each order
- [ ] Status action: require_admin, verify_csrf, order_can_transition, order_set_status

**Done when:** customers get a 403, and an invalid status change shows an error

---

## BE-08
**Inventory and product form**

- **When:** Fri Dec 4
- **Hours (rough):** 5
- **Files:** `admin/inventory.php`, `admin/product_form.php`, `actions/admin/product_delete.php`, `actions/admin/product_restore.php`
- **Needs first:** DB-09 (Admin product and category functions)
- **Others waiting on this:** BE-10 (Full test on the live site)

**To do**

- [ ] Validate price (money), stock (whole number, 0 and up), category
- [ ] Two uploads with storage_upload_image: product-images and payment-qr
- [ ] Delete = archive if the product has orders

**Done when:** uploads work on the live site, and archived products disappear from the shop

---

## BE-09
**Categories, customers, sales pages**

- **When:** Sat Dec 5
- **Hours (rough):** 3
- **Files:** `admin/categories.php`, `admin/customers.php`, `admin/sales.php`
- **Needs first:** DB-08 (Dashboard and sales queries); DB-09 (Admin product and category functions); DB-10 (Customer functions)

**To do**

- [ ] Give categories + customers to Christian if they're done with DB-10 (DB-11)
- [ ] Sales: sales_last_30_days, add up totalEarned and orderCount

**Done when:** all 3 pages work with the real data

---

## BE-10
**Full test on the live site**

- **When:** Sat Dec 5
- **Hours (rough):** 3
- **Files:** `(no files)`
- **Needs first:** BE-04 (Checkout); BE-05 (My Orders, received and cancel); BE-07 (Admin dashboard and status buttons); BE-08 (Inventory and product form)
- **Others waiting on this:** BE-11 (Feature freeze and final deploy)

**To do**

- [ ] Place an order, move it to Completed as admin, check the sales report
- [ ] Post bugs in the GC with who owns the file

**Done when:** the whole order cycle works on the live URL

---

## BE-11
**Feature freeze and final deploy**

- **When:** Sun Dec 6
- **Hours (rough):** 3
- **Files:** `docs/DEPLOY.md`
- **Needs first:** BE-10 (Full test on the live site)

**To do**

- [ ] Freeze at 12 noon, bug fixes only after that
- [ ] Final merge, check health.php, log in with both demo accounts
- [ ] Send Eichii the live URL, demo accounts and setup steps

**Done when:** the submission checklist in docs/DEPLOY.md is all checked

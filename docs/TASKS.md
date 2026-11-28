# Tasks by developer

Three developers, split by layer. Names are the lead's first guess. Swap them here if the team agrees on a different split.

| Role | Who | Owns |
|---|---|---|
| Lead + back-end | Ezekiel | Foundation, every controller and action, deploys, pull request reviews |
| Front-end | Ronel | Every view, `assets/css`, `assets/js`, matching the Canva mock-ups, responsive layout |
| Database | Christian | Supabase project, `sql/`, every function in `includes/repo/`, SQL export for submission |

Sebastian's ERD (due **Mon, Nov 30**) is the source of truth for tables. The database dev reconciles `sql/01_schema.sql` with it on Nov 30. If a name changes, update the repo function, not the controllers.

Each line ends with what it unblocks. **Bold** items block someone else, so do them first.

---

## Lead + back-end (Ezekiel)

**Already done (foundation):** bootstrap, config, PDO helpers, validation, CSRF, flash, auth guards, guest cart, order-status rules, Supabase upload helper, layouts, login/register/logout, health check, Dockerfile, schema draft, seed, contracts.

| When | Task | Unblocks |
|---|---|---|
| Nov 29 | **Create the GitHub repo, push the foundation, add Ronel and Christian.** Protect `main` (pull requests only). | everyone |
| Nov 29 | **Create the Render web service from the repo** (docs/DEPLOY.md). Confirm `/health.php` shows `database: ok`. | the hosting risk |
| Nov 30 | Share the Supabase credentials with each dev **privately** (DM, never the group chat or Git). | local setup |
| Dec 1 | `products.php`, `product.php`, `index.php` best sellers | front-end catalog |
| Dec 1 | `actions/cart_add.php`, `buy_now.php`, `cart_update.php` (JSON), `cart_remove.php`, `cart.php` (guest + DB lines) | front-end cart |
| Dec 2 | `checkout.php`: validation, QR rule, `order_place()`, out-of-stock handling, clears cart or `buy_now` | the order flow |
| Dec 3 | `orders.php`, `actions/order_received.php`, `actions/order_cancel.php`, auto-complete backup call | QA of the customer side |
| Dec 3 | `profile.php` (email duplicate check), `actions/address_save.php`, `address_delete.php` | checkout address picker |
| Dec 4 | `admin/index.php` + `actions/admin/order_status.php` | front-end dashboard |
| Dec 4 | `admin/inventory.php`, `admin/product_form.php` (two uploads, price-change QR rule), `product_delete.php`, `product_restore.php` | owner can manage stock |
| Dec 5 | Hand off to the DB dev if they're free: `admin/categories.php`, `admin/customers.php` + `customer_toggle.php`, `admin/sales.php` | — |
| Dec 5 | Full order cycle on the live URL. Triage bugs to owners. | QA |
| Dec 6 | Freeze at noon. Final deploy. Write the setup guide for the docs. Confirm demo accounts work live. | submission |

**Every day as lead:** review and merge pull requests within a few hours; post a 3-line status in the group chat at night (done, next, blocked); keep `main` deployable.

## Front-end (Ronel)

Preview any view without a database: `http://localhost/MimiGuru/dev/preview.php`.

| When | Task | Unblocks |
|---|---|---|
| Nov 30 | **Put the palette from the docs into the `:root` tokens in `assets/css/app.css`.** Restyle `views/layout.php`, `auth/login`, `auth/register`. | consistent look on every page |
| Dec 1 | `views/home.php`: brand intro, mascot, logo, best sellers, testimonials (quotes from the Facebook page) | — |
| Dec 1 | `views/products/index.php`: category bar, search box, sort dropdown, product cards linking to `/products/{id}` | — |
| Dec 2 | `views/products/show.php`: photo, details, qty, buyer's note, Add to Cart and Buy Now (two forms) | cart testing |
| Dec 2 | Apply the Canva mock-ups to everything built so far | — |
| Dec 3 | `views/cart.php` with live qty changes via `postForm()`; works without JS too | — |
| Dec 3 | `views/checkout.php`: Pickup/Delivery toggle shows/hides the address section; Cash on Pickup only when Pickup; QR + reference field only for E-wallet | back-end checkout testing |
| Dec 4 | `views/orders/index.php`: status chips, item list, Order Received / Cancel buttons, Share on Facebook after Completed | — |
| Dec 4 | `views/profile.php` with the address book | — |
| Dec 4 | `views/admin/dashboard.php`: 4 summary cards, orders table, row expands to details and status buttons | — |
| Dec 5 | `admin/inventory`, `admin/product_form`, `admin/categories`, `admin/customers`, `admin/sales` (Chart.js from cdnjs) | — |
| Dec 5 | Responsive pass at 375 px and 768 px; error page; empty states ("No orders yet") | QA |

**Rules:** only the variables in docs/CONTRACTS.md; `e()` on every printed value; every form works without JavaScript.

## Database (Christian)

Test queries in the Supabase SQL editor first, then wrap them in the repo function. `includes/repo/users.php` is the finished example to copy.

| When | Task | Unblocks |
|---|---|---|
| Nov 30 | **Create the Supabase project** (region: Southeast Asia / Singapore). Invite the lead. | everything |
| Nov 30 | **Reconcile `sql/01_schema.sql` with Sebastian's ERD, then run `01` to `05` in order.** | everyone's local setup |
| Nov 30 | Upload the owner's QR images to the `payment-qr` bucket; note the store QR URL for `STORE_QR_URL` | checkout |
| Dec 1 | **`catalog.php`: `categories_all`, `products_list`, `products_find`, `products_find_many`, `products_best_sellers`** | catalog pages |
| Dec 1 | **`cart.php`: all six functions** (caps qty at stock) | cart |
| Dec 2 | **`order_place()`**: the stock-deducting transaction, `OutOfStockException` | checkout |
| Dec 2 | `addresses.php`, `users_update_profile` | profile, checkout |
| Dec 3 | `orders_for_user`, `order_find_for_user`, `order_find`, `orders_admin_list`, `order_status_history` | My Orders, dashboard |
| Dec 3 | `order_set_status()` with restock on cancel; `orders_auto_complete()` | status buttons |
| Dec 4 | `reports.php`: `dashboard_stats`, `sales_last_30_days`; admin catalog functions; `customers_list`, `customer_set_active` | dashboard, sales, inventory |
| Dec 5 | Take over the categories/customers/sales controllers if the lead asks. Check the slowest pages. | — |
| Dec 6 | Export the database for submission (Supabase → Database → Backups, or `pg_dump`). Final ERD image to Eichii. | docs, submission |

**Rules:** prepared statements with named placeholders only; no booleans bound as parameters (write `true`/`false` in the SQL); every customer-facing function takes `$userId`.

---

## Integration checkpoints (whole team)

| When | Check | Who runs it |
|---|---|---|
| Dec 1 night | Live URL shows the home page; login works with the demo accounts | lead |
| Dec 3 night | Guest adds to cart → logs in → cart kept → places a pickup order | lead + front-end |
| Dec 5 night | Full cycle live: order → admin moves it to Completed → appears in the sales report | everyone |
| Dec 6 noon | Feature freeze. From here, bug fixes only. | lead |
| Dec 7 to 8 | Shanley runs the professor's checklist on the live URL; bugs go to the file's owner | QA |

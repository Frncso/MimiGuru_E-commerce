# Front-end tasks (Ezekiel, lead takes over)

The designers (Clarence and Mercado) make the mockups, they don't code. Ezekiel turns them into views. Anyone ahead on their own tickets can grab one of these, just say so in the GC first.

12 tickets, around 36 hours total. Tick the boxes as you go.
If something you need isn't done yet, message the person who owns it instead of waiting quietly.

> **Dec 4 update:** all 12 are built from the Dec 2 and Dec 4 mockups. The admin sidebar is a darker olive than the top bar, so they don't blend like in the mockup. What's left is the phone check during QA (Shanley).

| Ticket | Day | Hours | Waiting on |
|---|---|---|---|
| [FE-01](#fe-01) Colors, layout, login and register | Mon Nov 30 | 3 | - |
| [FE-02](#fe-02) Home page | Tue Dec 1 | 3 | FE-01 |
| [FE-03](#fe-03) Products page | Tue Dec 1 | 3 | FE-01 |
| [FE-04](#fe-04) Product page | Wed Dec 2 | 2 | FE-03 |
| [FE-05](#fe-05) Apply the Canva mockups | Wed Dec 2 | 3 | mockups |
| [FE-06](#fe-06) Cart page | Thu Dec 3 | 3 | FE-04 |
| [FE-07](#fe-07) Checkout page | Thu Dec 3 | 4 | FE-06 |
| [FE-08](#fe-08) My Orders page | Fri Dec 4 | 2 | FE-01 |
| [FE-09](#fe-09) Profile and address book | Fri Dec 4 | 2 | FE-01 |
| [FE-10](#fe-10) Admin dashboard | Fri Dec 4 | 4 | FE-01 |
| [FE-11](#fe-11) Inventory and product form | Sat Dec 5 | 3 | FE-10 |
| [FE-12](#fe-12) Last admin pages and phone check | Sat Dec 5 | 4 | FE-10 |

---

## FE-01
**Colors, layout, login and register**

- **When:** Mon Nov 30
- **Hours (rough):** 3
- **Files:** `assets/css/app.css`, `views/layout.php`, `views/admin/layout.php`, `views/auth/*`
- **Others waiting on this:** FE-02 (Home page), FE-03 (Products page), FE-08 (My Orders page), FE-09 (Profile and address book), FE-10 (Admin dashboard)

**To do**

- [ ] We use Bootstrap 5 from the CDN (already in both layouts). The palette is in app.css as a default (--mimi-* colors mapped onto Bootstrap's --bs-* ones). Change those lines once the designers decide
- [ ] Header and footer (best guess until the mockup comes)
- [ ] Style the forms, buttons and flash messages

**Done when:** login and register look like our design on phone and desktop

---

## FE-02
**Home page**

- **When:** Tue Dec 1
- **Hours (rough):** 3
- **Files:** `views/home.php`
- **Needs first:** FE-01 (Colors, layout, login and register)
- **Goes with:** BE-02 (Catalog pages)

**To do**

- [ ] Brand name, short intro, bear mascot, logo
- [ ] See Products button, best sellers grid
- [ ] Testimonials (quotes from our FB page)

**Done when:** it looks right in dev/preview.php and on the real page

---

## FE-03
**Products page**

- **When:** Tue Dec 1
- **Hours (rough):** 3
- **Files:** `views/products/index.php`
- **Needs first:** FE-01 (Colors, layout, login and register)
- **Others waiting on this:** FE-04 (Product page)
- **Goes with:** BE-02 (Catalog pages)

**To do**

- [ ] Category bar (links with ?category=)
- [ ] Search box (?q=) and sort dropdown (?sort=)
- [ ] Cards link to /products/{id}
- [ ] "No products found" when empty

**Done when:** the search and filters keep their values after you submit

---

## FE-04
**Product page**

- **When:** Wed Dec 2
- **Hours (rough):** 2
- **Files:** `views/products/show.php`
- **Needs first:** FE-03 (Products page)
- **Others waiting on this:** FE-06 (Cart page)
- **Goes with:** BE-02 (Catalog pages), BE-03 (Cart actions and cart page)

**To do**

- [ ] Photo, name, price, description, stock left
- [ ] Qty (max = stock) and buyer's note
- [ ] Two forms: Add to Cart and Buy Now
- [ ] Out of stock = buttons disabled

**Done when:** an out of stock product can't be added to the cart

---

## FE-05
**Apply the Canva mockups**

- **When:** Wed Dec 2
- **Hours (rough):** 3
- **Files:** `assets/css/app.css`, `views/*`
- **Needs first:** mockups from Clarence & Mercado

**To do**

- [ ] Match the colors, fonts and spacing from Clarence and Mercado's mockups
- [ ] Update FE-01 to FE-04 to match

**Done when:** the pages so far look like the mockups

---

## FE-06
**Cart page**

- **When:** Thu Dec 3
- **Hours (rough):** 3
- **Files:** `views/cart.php`, `assets/js/app.js`
- **Needs first:** FE-04 (Product page)
- **Others waiting on this:** FE-07 (Checkout page)
- **Goes with:** BE-03 (Cart actions and cart page)

**To do**

- [ ] Table: product, unit price, qty, line total, delete
- [ ] Changing qty uses postForm() and updates the totals
- [ ] Keep an Update button so it works without JS

**Done when:** the total updates without reloading the page

---

## FE-07
**Checkout page**

- **When:** Thu Dec 3
- **Hours (rough):** 4
- **Files:** `views/checkout.php`
- **Needs first:** FE-06 (Cart page)
- **Goes with:** BE-04 (Checkout)

**To do**

- [ ] Pickup / Delivery radio, hide the address part for pickup
- [ ] Saved address dropdown + new address fields, delivery notes
- [ ] Payment radio (cash only for pickup), QR image, "send exactly", reference no.
- [ ] Show $errors under each field

**Done when:** the toggles work and the errors show in the right place

---

## FE-08
**My Orders page**

- **When:** Fri Dec 4
- **Hours (rough):** 2
- **Files:** `views/orders/index.php`
- **Needs first:** FE-01 (Colors, layout, login and register)
- **Goes with:** BE-05 (My Orders, received and cancel)

**To do**

- [ ] Each order: status chip, items, total
- [ ] Buttons from $order['actions'] with order_action_label()
- [ ] Share on Facebook button after Completed
- [ ] "No orders yet" when empty

**Done when:** buttons only show when that action is allowed

---

## FE-09
**Profile and address book**

- **When:** Fri Dec 4
- **Hours (rough):** 2
- **Files:** `views/profile.php`
- **Needs first:** FE-01 (Colors, layout, login and register)
- **Goes with:** BE-06 (Profile and address book)

**To do**

- [ ] Profile form
- [ ] Address list with edit and delete (data-confirm)
- [ ] Add address form

**Done when:** you can add, edit and delete an address

---

## FE-10
**Admin dashboard**

- **When:** Fri Dec 4
- **Hours (rough):** 4
- **Files:** `views/admin/dashboard.php`
- **Needs first:** FE-01 (Colors, layout, login and register)
- **Others waiting on this:** FE-11 (Inventory and product form), FE-12 (Last admin pages and phone check)
- **Goes with:** BE-07 (Admin dashboard and status buttons)

**To do**

- [ ] 4 summary cards
- [ ] Status filter tabs (?status=)
- [ ] Orders table, click a row to show items, notes, address, payment ref
- [ ] Status buttons as small POST forms

**Done when:** it works on a phone with the table scrolling sideways

---

## FE-11
**Inventory and product form**

- **When:** Sat Dec 5
- **Hours (rough):** 3
- **Files:** `views/admin/inventory.php`, `views/admin/product_form.php`
- **Needs first:** FE-10 (Admin dashboard)
- **Goes with:** BE-08 (Inventory and product form)

**To do**

- [ ] Table with stock, low stock highlight, archived label
- [ ] Form with enctype="multipart/form-data", show current photo and QR

**Done when:** the add and edit forms show errors and keep what was typed

---

## FE-12
**Last admin pages and phone check**

- **When:** Sat Dec 5
- **Hours (rough):** 4
- **Files:** `views/admin/categories.php`, `views/admin/customers.php`, `views/admin/sales.php`
- **Needs first:** FE-10 (Admin dashboard)
- **Goes with:** BE-09 (Categories, customers, sales pages)

**To do**

- [ ] Sales: bar chart with Chart.js (from cdnjs) + total earned
- [ ] Categories and customers tables
- [ ] Check every page at 375px and 768px wide

**Done when:** nothing breaks or scrolls sideways on a phone

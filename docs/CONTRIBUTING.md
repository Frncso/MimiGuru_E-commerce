# How we work

## Git

- `main` should always work. Render redeploys every time something is merged into it.
- One branch per ticket: `be/checkout`, `fe/cart-page`, `db/order-place`.
- Open a pull request when the ticket is done. Ezekiel reviews it the same day.
- Pull `main` every morning.
- Only edit your own files (see docs/CONTRACTS.md). If you need something changed in someone else's file, ask them.
- Before committing, check that `config.local.php` is NOT in the list.

Commit messages should say what you did, like `add cart qty update`, not `update` or `asdf`.

## Before you open a pull request

- [ ] It works on localhost with the seed data
- [ ] Everything you print uses `e()` (or `money()` / `nice_date()`)
- [ ] SQL uses `:placeholders`, no variables pasted into the SQL string
- [ ] POST forms have `csrf_field()`, POST handlers call `verify_csrf()` first
- [ ] Logged-in pages start with `require_login()` or `require_admin()`
- [ ] Wrong input shows an error message, right input shows a success message
- [ ] If you changed what a view gets or what a function returns, you updated docs/CONTRACTS.md and dev/fixtures.php

## PHP style

- 4 spaces. Functions are `snake_case`, variables are `$camelCase`.
- Repo functions start with the table name: `products_find`, `cart_add`, `order_place`.
- No `echo` in the page files. Pass the data to `render()` and print it in the view.
- SQL only goes in `includes/repo/`.
- Views only have `if`, `foreach`, and the helper functions. No queries.

## Postgres things to remember

- Booleans: write `true` / `false` in the SQL itself, don't pass PHP booleans as parameters.
- Search: `name ILIKE :q` with `'%' . $q . '%'`.
- Getting the new id: `INSERT ... RETURNING id`, then `db_value()`.
- Money (`numeric`) comes back as a string like `"450.00"`. Do the math in SQL.

## Talking

- Stuck for 30 minutes? Post it in the GC with what you tried.
- Before you sleep: 3 lines in the GC. What you finished, what's next, what you're stuck on.

## CSS

- Bootstrap 5.3.3 from the CDN, already in both layouts. Use its classes first (`container`, `row`/`col-*`, `card`, `btn btn-primary`, `form-control`, `table`, `alert`).
- Only put CSS in `assets/css/app.css` when Bootstrap has nothing for it. No hex colors in views or `style=""`.
- Docs and examples: https://getbootstrap.com/docs/5.3/

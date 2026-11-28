# How we work

## Git

- `main` is always deployable. Render redeploys every push to `main`.
- One branch per task: `be/checkout`, `fe/cart-page`, `db/order-place`.
- Small pull requests into `main`. The lead reviews; merge within the same day.
- Pull `main` into your branch every morning: `git pull origin main`.
- Only edit files your role owns (see docs/CONTRACTS.md). Need a change in someone else's file? Ask them, or note it in your pull request.
- Before every commit: `git status`. `config.local.php` must never appear.

Commit messages: what changed, in plain words. `Add cart qty update endpoint`, not `update`.

## Pull request checklist

- [ ] Works on `localhost` with the seed data
- [ ] Every printed value uses `e()` (or `money()` / `nice_date()`)
- [ ] Every SQL value is a named placeholder. No variables inside SQL strings.
- [ ] Every POST form has `csrf_field()`; every POST handler calls `verify_csrf()` first
- [ ] Protected pages call `require_login()` or `require_admin()` at the top
- [ ] Bad input shows a clear message, and good input shows a success message
- [ ] Contract changes are reflected in docs/CONTRACTS.md and dev/fixtures.php

## PHP style

- PHP 8.2. 4-space indent. `snake_case` functions, `$camelCase` variables in controllers and views.
- Repo functions are named after the table: `products_find`, `cart_add`, `order_place`.
- No `echo` in controllers. Pass data to `render()`, print in views.
- No SQL in controllers or views. Only in `includes/repo/`.
- No logic in views beyond `if` / `foreach` and formatting helpers.

## Postgres notes

- Booleans: write `true` / `false` in the SQL, don't bind PHP booleans as parameters.
- Case-insensitive search: `name ILIKE :q` with `'%' . $q . '%'` as the value.
- New ids: `INSERT ... RETURNING id`, then `db_value()`.
- Money: `numeric(10,2)` comes back as a string like `"450.00"`. Do math in SQL or cast with `(float)` only for display.

## Talking to each other

- Blocked for more than 30 minutes? Post it in the group chat with what you tried.
- Nightly 3-line status: done today, doing tomorrow, blocked on.

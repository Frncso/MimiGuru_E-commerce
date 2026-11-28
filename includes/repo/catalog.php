<?php
/**
 * categories + products tables. Owner: database developer.
 * Each function's docblock is the contract the back-end codes against. Change a signature only after telling the lead.
 *
 * Product row shape used everywhere:
 *   id, category_id, category_name, name, description, price (string, e.g. "450.00"),
 *   stock (int), image_url, qr_image_url, is_active (bool), created_at, updated_at
 */

/* ---------- Categories ---------- */

/** @return array id, name — ordered by name */
function categories_all(): array
{
    todo('categories_all (DB)');
}

/** Admin Categories page. @return array id, name, product_count */
function categories_with_counts(): array
{
    todo('categories_with_counts (DB)');
}

function category_create(string $name): int
{
    todo('category_create (DB)');
}

function category_rename(int $id, string $name): void
{
    todo('category_rename (DB)');
}

/** @return bool false if the category still has products (nothing deleted) */
function category_delete(int $id): bool
{
    todo('category_delete (DB)');
}

/* ---------- Products: shop side (active products only) ---------- */

/**
 * Products page.
 * @param array $filters q (search text, matches name/description), category_id (int|null),
 *                       sort: newest | price_asc | price_desc | best_selling
 * @return array product rows
 */
function products_list(array $filters): array
{
    todo('products_list (DB)');
}

/** Home page. Most units sold in completed orders; falls back to newest if no sales yet. */
function products_best_sellers(int $limit = 8): array
{
    todo('products_best_sellers (DB)');
}

/** Product page and cart checks. Archived products return null unless $includeArchived. */
function products_find(int $id, bool $includeArchived = false): ?array
{
    todo('products_find (DB)');
}

/** Guest cart page: several products at once. @return array product rows keyed by id */
function products_find_many(array $ids): array
{
    todo('products_find_many (DB)');
}

/* ---------- Products: admin side ---------- */

/** Inventory page: all products including archived, with category_name. */
function products_admin_list(): array
{
    todo('products_admin_list (DB)');
}

/** @param array $data category_id, name, description, price, stock, image_url, qr_image_url */
function product_create(array $data): int
{
    todo('product_create (DB)');
}

/**
 * Only keys present in $data are changed.
 * Rule: if price changes and no new qr_image_url is given, set qr_image_url to NULL
 * (the old QR would charge the old price).
 */
function product_update(int $id, array $data): void
{
    todo('product_update (DB)');
}

function product_has_orders(int $id): bool
{
    todo('product_has_orders (DB)');
}

/** Hide from the shop, keep history. Also removes it from every cart. */
function product_set_active(int $id, bool $active): void
{
    todo('product_set_active (DB)');
}

/** Hard delete. Only call when product_has_orders() is false. */
function product_delete(int $id): void
{
    todo('product_delete (DB)');
}

<?php
// categories + products
// tell Ezekiel before changing what a function takes or returns, BE code depends on it
//
// a product row looks like:
// id, category_id, category_name, name, description, price ("450.00"), stock, image_url,
// qr_image_url, is_active, created_at, updated_at

// ---- categories ----

// id, name (sorted by name)
function categories_all(): array
{
    return db_all('SELECT id, name FROM categories ORDER BY name');
}

// for the admin categories page: id, name, product_count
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

// return false if it still has products (don't delete it)
function category_delete(int $id): bool
{
    todo('category_delete (DB)');
}

// ---- products (shop side, active products only) ----

// $filters: q (search name/description), category_id (int or null),
//           sort = newest | price_asc | price_desc | best_selling
function products_list(array $filters): array
{
    $sort = in_array($filters['sort'] ?? '', ['newest', 'price_asc', 'price_desc', 'best_selling'], true) ? $filters['sort'] : 'newest';
    return db_all('SELECT * FROM product_search(:q, :category_id, :sort)', [
        'q'           => (string) ($filters['q'] ?? ''),
        'category_id' => $filters['category_id'] ?: null,
        'sort'        => $sort,
    ]);
}

// most sold in completed orders, just show newest if there's no sales yet
function products_best_sellers(int $limit = 8): array
{
    return db_all('SELECT * FROM products_best_sellers(:limit)', ['limit' => $limit]);
}

// null if not found or archived (unless $includeArchived)
function products_find(int $id, bool $includeArchived = false): ?array
{
    $sql = 'SELECT * FROM v_products WHERE id = :id' . ($includeArchived ? '' : ' AND is_active');
    return db_one($sql, ['id' => $id]);
}

// for the guest cart, returns products keyed by id
function products_find_many(array $ids): array
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $rows = db_all('SELECT * FROM v_products WHERE id = ANY(:ids::bigint[])', ['ids' => '{' . implode(',', $ids) . '}']);
    return array_column($rows, null, 'id');
}

// ---- products (admin) ----

// all products including archived
function products_admin_list(): array
{
    todo('products_admin_list (DB)');
}

// $data: category_id, name, description, price, stock, image_url, qr_image_url
function product_create(array $data): int
{
    todo('product_create (DB)');
}

// only update the keys that are in $data
// IMPORTANT: if the price changes and there's no new qr_image_url, set qr_image_url to NULL
// (the old QR still has the old price)
function product_update(int $id, array $data): void
{
    todo('product_update (DB)');
}

function product_has_orders(int $id): bool
{
    todo('product_has_orders (DB)');
}

// archive / unarchive. archiving also removes it from everyone's cart
function product_set_active(int $id, bool $active): void
{
    todo('product_set_active (DB)');
}

// only if product_has_orders() is false
function product_delete(int $id): void
{
    todo('product_delete (DB)');
}

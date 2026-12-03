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
    return db_all('SELECT c.id, c.name, count(p.id)::int AS product_count
                      FROM categories c LEFT JOIN products p ON p.category_id = c.id
                     GROUP BY c.id ORDER BY c.name');
}

function category_create(string $name): int
{
    return (int) db_value('INSERT INTO categories (name) VALUES (btrim(:name)) RETURNING id', ['name' => $name]);
}

function category_rename(int $id, string $name): void
{
    db_exec('UPDATE categories SET name = btrim(:name) WHERE id = :id', ['id' => $id, 'name' => $name]);
}

// return false if it still has products (don't delete it)
function category_delete(int $id): bool
{
    return (bool) db_value('SELECT category_delete(:id)', ['id' => $id]);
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
    return db_all('SELECT * FROM v_inventory ORDER BY is_active DESC, name');
}

// $data: category_id, name, description, price, stock, image_url, qr_image_url
function product_create(array $data): int
{
    return (int) db_value(
        'INSERT INTO products (category_id, name, description, price, stock, image_url, qr_image_url)
         VALUES (:category_id, btrim(:name), :description, :price, :stock, :image_url, :qr_image_url) RETURNING id',
        [
            'category_id'  => $data['category_id'] ?: null,
            'name'         => $data['name'],
            'description'  => (string) ($data['description'] ?? ''),
            'price'        => $data['price'],
            'stock'        => (int) $data['stock'],
            'image_url'    => ($data['image_url'] ?? '') ?: null,
            'qr_image_url' => ($data['qr_image_url'] ?? '') ?: null,
        ]
    );
}

// only update the keys that are in $data
// IMPORTANT: if the price changes and there's no new qr_image_url, set qr_image_url to NULL
// (the old QR still has the old price)
function product_update(int $id, array $data): void
{
    $allowed = ['category_id', 'name', 'description', 'price', 'stock', 'image_url', 'qr_image_url'];
    $data = array_intersect_key($data, array_flip($allowed));
    if (!$data) {
        return;
    }
    // the QR rule (no per-product QRs anymore, but keep the column honest)
    if (array_key_exists('price', $data) && !array_key_exists('qr_image_url', $data)) {
        $old = db_value('SELECT price FROM products WHERE id = :id', ['id' => $id]);
        if ($old !== null && (float) $old !== (float) $data['price']) {
            $data['qr_image_url'] = null;
        }
    }
    $sets = [];
    foreach (array_keys($data) as $key) {
        $sets[] = "{$key} = :{$key}";
    }
    db_exec('UPDATE products SET ' . implode(', ', $sets) . ' WHERE id = :id', $data + ['id' => $id]);
}

function product_has_orders(int $id): bool
{
    return (bool) db_value('SELECT EXISTS (SELECT 1 FROM order_items WHERE product_id = :id)', ['id' => $id]);
}

// archive / unarchive. archiving also removes it from everyone's cart
function product_set_active(int $id, bool $active): void
{
    db_transaction(function () use ($id, $active) {
        db_exec('UPDATE products SET is_active = :active WHERE id = :id', ['id' => $id, 'active' => $active ? 'true' : 'false']);
        if (!$active) {
            db_exec('DELETE FROM cart_items WHERE product_id = :id', ['id' => $id]);
        }
    });
}

// only if product_has_orders() is false
function product_delete(int $id): void
{
    db_value('SELECT product_delete(:id)', ['id' => $id]);
}

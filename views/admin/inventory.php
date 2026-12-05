<?php
// vars: $products (v_inventory rows, archived too), $categories, $q,
//       $form {open, product (null = adding), errors, old} for the Add/Edit Product pop-up (Admin/4.png)
// Edit buttons carry data-product, app.js fills the pop-up from it. without js they link to ?edit=ID
$p = $form['product'];
$old = $form['old'];
$errors = $form['errors'];
$val = fn (string $key) => $old[$key] ?? ($p[$key] ?? '');
$action = $p ? url('admin/inventory/' . (int) $p['id'] . '/edit') : url('admin/inventory/new');
?>
<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-2">
    <div>
        <h1 class="admin-title">Inventory</h1>
        <p class="admin-sub mb-0">Manage your products and stock.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-3 flex-grow-1 justify-content-end">
        <form class="admin-search" method="get" action="<?= url('admin/inventory') ?>" role="search">
            <i class="bi bi-search"></i>
            <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Search product" aria-label="Search product">
        </form>
        <a class="btn btn-add" href="<?= url('admin/inventory?add=1') ?>" data-product-open><i class="bi bi-plus-lg me-2"></i>Add Product</a>
    </div>
</div>
<p class="mb-4"><a class="view-all small" href="<?= url('admin/categories') ?>"><i class="bi bi-tags me-1"></i>Manage categories</a></p>

<section class="admin-card p-2 p-md-3">
    <?php if (!$products): ?>
        <p class="text-center text-body-secondary py-5 mb-0">
            <?= $q !== '' ? 'No products match "' . e($q) . '". <a href="' . url('admin/inventory') . '">Show all</a>' : 'No products yet. Add your first one.' ?>
        </p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="admin-table admin-table--stack">
                <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th class="text-end pe-4">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($products as $row): ?>
                    <?php
                    $archived = !$row['is_active'];
                    $low = stock_state((int) $row['stock']) !== 'in';
                    $json = json_encode([
                        'id' => (int) $row['id'], 'name' => $row['name'], 'description' => $row['description'],
                        'price' => (float) $row['price'], 'stock' => (int) $row['stock'], 'category_id' => $row['category_id'],
                        'image' => $row['image_url'] ?: asset('img/placeholder.svg'),
                        'action' => url('admin/inventory/' . (int) $row['id'] . '/edit'),
                    ]);
                    ?>
                    <tr class="<?= $archived ? 'is-archived' : '' ?>">
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img class="inv-photo" src="<?= e($row['image_url'] ?: asset('img/placeholder.svg')) ?>" alt="" loading="lazy">
                                <div>
                                    <div class="fs-5"><?= e($row['name']) ?></div>
                                    <div class="small text-body-secondary"><?= e($row['category_name'] ?? 'No category') ?>
                                        <?php if ($archived): ?><span class="pill pill-sm st-cancelled ms-1">Archived</span><?php endif; ?></div>
                                </div>
                            </div>
                        </td>
                        <td data-label="Price"><?= money_short($row['price']) ?></td>
                        <td data-label="Stock">
                            <b class="<?= $low ? 'low-stock' : '' ?>"><?= (int) $row['stock'] ?></b>
                            <?php if ((int) $row['stock'] === 0): ?><span class="low-stock small ms-3">Sold out</span>
                            <?php elseif ($low): ?><span class="low-stock small ms-3">Low stock</span><?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-admin-outline me-2" href="<?= url('admin/inventory?edit=' . (int) $row['id']) ?>" data-product-open data-product="<?= e($json) ?>">Edit</a>
                            <?php if ($archived): ?>
                                <form class="d-inline" method="post" action="<?= url('actions/admin/product_restore.php') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn btn-admin">Restore</button>
                                </form>
                            <?php else: ?>
                                <form class="d-inline" method="post" action="<?= url('actions/admin/product_delete.php') ?>"
                                      data-confirm="Delete <?= e($row['name']) ?>? If it's in an old order, it gets archived (hidden from the shop) instead.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn btn-admin-del">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="modal fade" id="productFormModal" tabindex="-1" aria-labelledby="productFormTitle" aria-hidden="true"<?= $form['open'] ? ' data-open-on-load' : '' ?>>
    <div class="modal-dialog modal-dialog-centered admin-pop-dialog">
        <form class="modal-content admin-pop" method="post" action="<?= $action ?>" data-new-action="<?= url('admin/inventory/new') ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <h2 class="admin-pop-title" id="productFormTitle" data-add="Add Product" data-edit="Edit Product"><?= $p ? 'Edit Product' : 'Add Product' ?></h2>

            <div class="mb-3">
                <label class="form-label" for="pf-name">Product name</label>
                <input class="form-control" id="pf-name" name="name" maxlength="100" required value="<?= e($val('name')) ?>" placeholder="Bucket Hat">
                <?= field_error($errors, 'name') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="pf-description">Description</label>
                <textarea class="form-control" id="pf-description" name="description" rows="3" maxlength="1000" placeholder="A handmade crochet bucket hat with a smiling frog face."><?= e($val('description')) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label" for="pf-price">Price (₱)</label>
                    <input class="form-control" id="pf-price" name="price" inputmode="decimal" required value="<?= e($val('price')) ?>" placeholder="100">
                    <?= field_error($errors, 'price') ?>
                </div>
                <div class="col-6">
                    <label class="form-label" for="pf-stock">Stock</label>
                    <input class="form-control" id="pf-stock" name="stock" type="number" min="0" max="9999" required value="<?= e($val('stock')) ?>" placeholder="12">
                    <?= field_error($errors, 'stock') ?>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="pf-category">Category</label>
                <select class="form-select" id="pf-category" name="category_id" required>
                    <option value="" disabled<?= $val('category_id') === '' ? ' selected' : '' ?>>Choose a category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= (string) $val('category_id') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category_id') ?>
            </div>
            <div class="mb-4">
                <span class="form-label d-block" id="pf-image-label">Product image</span>
                <label class="upload-box" for="pf-image">
                    <img src="<?= e($p['image_url'] ?? '') ?>" alt="" data-upload-preview<?= ($p['image_url'] ?? '') ? '' : ' hidden' ?>>
                    <i class="bi bi-cloud-arrow-up-fill"></i>
                    <span data-upload-name><?= $p ? 'Upload a new photo (or keep this one)' : 'Upload photo' ?></span>
                </label>
                <input class="visually-hidden" id="pf-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-labelledby="pf-image-label">
                <div class="small mt-1 opacity-75">JPG, PNG or WebP. Big phone photos are made smaller for you.</div>
                <?= field_error($errors, 'image') ?>
            </div>

            <div class="d-flex justify-content-end gap-3">
                <a class="btn btn-danger admin-pop-btn" href="<?= url('admin/inventory') ?>" data-bs-dismiss="modal">Cancel</a>
                <button type="submit" class="btn admin-pop-btn admin-pop-save">Save product</button>
            </div>
        </form>
    </div>
</div>

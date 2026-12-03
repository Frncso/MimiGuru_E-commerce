<?php
// vars: $categories [{id, name, product_count}], $errors (name, plus _id = which row the error belongs to), $old
$errorRow = $errors['_id'] ?? '';
?>
<p class="mb-2"><a class="view-all" href="<?= url('admin/inventory') ?>"><i class="bi bi-arrow-left me-1"></i>Inventory</a></p>
<h1 class="admin-title">Categories</h1>
<p class="admin-sub">The groups shoppers can filter by on the Products page.</p>

<div class="row g-4">
    <div class="col-lg-5 order-lg-2">
        <form class="admin-card p-4" method="post" action="<?= url('admin/categories') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="create">
            <h2 class="admin-card-title mb-3"><i class="bi bi-plus-circle"></i>Add a category</h2>
            <label class="form-label" for="cat-new">Category name</label>
            <input class="form-control mb-1<?= isset($errors['name']) && $errorRow === '' ? ' is-invalid' : '' ?>" id="cat-new" name="name" maxlength="60" required
                   value="<?= $errorRow === '' ? e($old['name']) : '' ?>" placeholder="Keychains">
            <?= $errorRow === '' ? field_error($errors, 'name') : '' ?>
            <button type="submit" class="btn btn-admin mt-3">Add category</button>
        </form>
    </div>
    <div class="col-lg-7">
        <section class="admin-card p-2 p-md-3">
            <table class="admin-table">
                <thead><tr><th>Name</th><th>Products</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $c): ?>
                    <?php $rowError = $errorRow === (string) $c['id']; ?>
                    <tr>
                        <td>
                            <form class="d-flex gap-2" method="post" action="<?= url('admin/categories') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="op" value="rename">
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <label class="visually-hidden" for="cat-<?= (int) $c['id'] ?>">Rename <?= e($c['name']) ?></label>
                                <input class="form-control<?= $rowError ? ' is-invalid' : '' ?>" id="cat-<?= (int) $c['id'] ?>" name="name" maxlength="60" value="<?= e($rowError ? $old['name'] : $c['name']) ?>">
                                <button type="submit" class="btn btn-admin-outline btn-sm">Rename</button>
                            </form>
                            <?= $rowError ? field_error($errors, 'name') : '' ?>
                        </td>
                        <td><?= (int) $c['product_count'] ?></td>
                        <td class="text-end">
                            <form method="post" action="<?= url('admin/categories') ?>" data-confirm="Delete the <?= e($c['name']) ?> category?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="op" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" class="btn btn-admin-del btn-sm"<?= (int) $c['product_count'] > 0 ? ' disabled title="Move its products to another category first"' : '' ?>>Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>
</div>

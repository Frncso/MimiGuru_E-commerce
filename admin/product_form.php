<?php
// add / edit product. the form itself is the pop-up on /admin/inventory,
// so GET just goes there, and a POST with mistakes shows the inventory page again with the pop-up open
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$id = int_param('id');
$product = $id ? products_find($id, true) : null;
if ($id && !$product) {
    abort(404, "That product doesn't exist anymore.");
}
if (!is_post()) {
    redirect('admin/inventory?' . ($id ? 'edit=' . $id : 'add=1'));
}
verify_csrf();

$old = [
    'name'        => input('name'),
    'description' => input('description'),
    'price'       => ltrim(str_replace(',', '', input('price')), '₱'),
    'stock'       => input('stock'),
    'category_id' => input('category_id'),
];
$errors = validate($old, [
    'name'        => 'required|max:100',
    'description' => 'max:1000',
    'price'       => 'required|money',
    'stock'       => 'required|int|min_value:0|max_value:9999',
    'category_id' => 'required|int',
], ['name' => 'Product name', 'category_id' => 'Category']);
if (!isset($errors['price']) && (float) $old['price'] <= 0) {
    $errors['price'] = 'Price must be more than 0.';
}
$categoryIds = array_column(categories_all(), 'id');
if (!isset($errors['category_id']) && !in_array((int) $old['category_id'], array_map('intval', $categoryIds), true)) {
    $errors['category_id'] = 'Choose a category from the list.';
}
if (!$product && !has_upload('image')) {
    $errors['image'] = 'Add a photo so buyers can see it.';
}

$imageUrl = null;
if (!$errors && has_upload('image')) {
    try {
        $imageUrl = storage_upload_image($_FILES['image'], 'product-images', 'products');
    } catch (InvalidArgumentException $e) {
        $errors['image'] = $e->getMessage();
    } catch (RuntimeException $e) {
        error_log($e->getMessage());
        $errors['image'] = 'The photo could not be saved right now. Try again in a moment.';
    }
}

if ($errors) {
    $products = products_admin_list();
    render('admin/inventory', [
        'title'      => 'Inventory · MimiGuru Admin',
        'products'   => $products,
        'categories' => categories_all(),
        'q'          => '',
        'form'       => ['open' => true, 'product' => $product, 'errors' => $errors, 'old' => $old],
    ], 'admin/layout');
    exit;
}

$data = [
    'name'        => $old['name'],
    'description' => $old['description'],
    'price'       => $old['price'],
    'stock'       => (int) $old['stock'],
    'category_id' => (int) $old['category_id'],
];
if ($imageUrl !== null) {
    $data['image_url'] = $imageUrl;
}

if ($product) {
    product_update($id, $data);
    flash('success', $data['name'] . ' saved.');
} else {
    product_create($data);
    flash('success', $data['name'] . ' added to the shop.');
}
redirect('admin/inventory');

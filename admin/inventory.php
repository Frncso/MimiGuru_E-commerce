<?php
// /admin/inventory (Admin/3.png). ?q= search, ?add=1 / ?edit=ID open the product pop-up (Admin/4.png)
// the pop-up form posts to /admin/inventory/new or /admin/inventory/{id}/edit (admin/product_form.php)
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$q = trim((string) ($_GET['q'] ?? ''));
$products = products_admin_list();
if ($q !== '') {
    $products = array_values(array_filter($products, fn ($p) => mb_stripos($p['name'] . ' ' . ($p['category_name'] ?? ''), $q) !== false));
}

$editId = int_param('edit');
$editing = $editId ? products_find($editId, true) : null;

render('admin/inventory', [
    'title'      => 'Inventory · MimiGuru Admin',
    'products'   => $products,
    'categories' => categories_all(),
    'q'          => $q,
    // the pop-up: open on load when ?add=1 or ?edit=ID (js also opens it without reloading)
    'form'       => [
        'open'    => $editing !== null || isset($_GET['add']),
        'product' => $editing,
        'errors'  => [],
        'old'     => [],
    ],
], 'admin/layout');

<?php
// /admin/categories: add, rename, delete (only empty ones). posts back here with op=create|rename|delete
// not in the Dec 4 mockup, so it uses the same pieces as Inventory. linked from Inventory ("Manage categories")
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$errors = [];
if (is_post()) {
    verify_csrf();
    $op = input('op');
    $id = int_param('id', 'POST');
    $name = input('name');

    if ($op === 'delete' && $id) {
        $deleted = category_delete($id);
        flash($deleted ? 'success' : 'error', $deleted
            ? 'Category deleted.'
            : 'That category still has products. Move them to another category (Inventory > Edit) first.');
        redirect('admin/categories');
    }

    $errors = validate(['name' => $name], ['name' => 'required|max:60'], ['name' => 'Category name']);
    if (!$errors) {
        try {
            if ($op === 'rename' && $id) {
                category_rename($id, $name);
                flash('success', 'Category renamed.');
            } else {
                category_create($name);
                flash('success', $name . ' added.');
            }
            redirect('admin/categories');
        } catch (PDOException $e) {
            if (($e->errorInfo[0] ?? '') !== '23505') {   // unique_violation
                throw $e;
            }
            $errors['name'] = 'There is already a category called ' . $name . '.';
        }
    }
    $errors['_id'] = $op === 'rename' ? (string) $id : '';
}

render('admin/categories', [
    'title'      => 'Categories · MimiGuru Admin',
    'categories' => categories_with_counts(),
    'errors'     => $errors,
    'old'        => ['name' => input('name')],
], 'admin/layout');


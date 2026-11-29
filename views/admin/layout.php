<?php
// admin layout, same bootstrap CDN as the main one
$navUser = nav_user();
$here = current_path();
$adminLinks = [
    'admin/'           => 'Dashboard',
    'admin/inventory'  => 'Inventory',
    'admin/categories' => 'Categories',
    'admin/customers'  => 'Customers',
    'admin/sales'      => 'Sales Report',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="admin">
<div class="container-fluid">
    <div class="row">
        <aside class="admin-nav col-md-3 col-lg-2 bg-white border-end p-3 d-flex flex-column gap-3">
            <a class="fw-bold text-decoration-none text-body fs-5" href="<?= url('admin/') ?>">MimiGuru Admin</a>
            <nav class="nav nav-pills flex-md-column flex-nowrap overflow-auto" aria-label="Admin">
                <?php foreach ($adminLinks as $path => $label): ?>
                    <?php $active = rtrim(strtok($here, '?'), '/') === rtrim($path, '/'); ?>
                    <a class="nav-link text-nowrap<?= $active ? ' active' : '' ?>" href="<?= url($path) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="mt-md-auto d-flex flex-md-column gap-2">
                <a href="<?= url('') ?>">View shop</a>
                <form method="post" action="<?= url('logout') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-link p-0">Log out<?= $navUser ? ' (' . e($navUser['username']) . ')' : '' ?></button>
                </form>
            </div>
        </aside>
        <main class="col-md-9 col-lg-10 p-4">
            <?php foreach (take_flashes() as $flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

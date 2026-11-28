<?php
/** Admin layout. Owner: front-end. Receives $title and $content. */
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
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="admin">
<div class="admin-shell">
    <aside class="admin-nav">
        <a class="brand" href="<?= url('admin/') ?>">MimiGuru Admin</a>
        <nav aria-label="Admin">
            <?php foreach ($adminLinks as $path => $label): ?>
                <?php $active = rtrim(strtok($here, '?'), '/') === rtrim($path, '/'); ?>
                <a href="<?= url($path) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-nav-foot">
            <a href="<?= url('') ?>">View shop</a>
            <form method="post" action="<?= url('logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="link-button">Log out<?= $navUser ? ' (' . e($navUser['username']) . ')' : '' ?></button>
            </form>
        </div>
    </aside>
    <main class="admin-main">
        <?php foreach (take_flashes() as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

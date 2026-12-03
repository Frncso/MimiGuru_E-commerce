<?php
// admin layout (Dec 4 mockup): dark olive sidebar, olive top bar with bell + avatar, sand content panel.
// the mockup had the sidebar and top bar in the same olive so they blended together. here the sidebar is
// a darker olive and the content panel has a rounded corner, so the 3 parts read as separate pieces.
// on phones the sidebar slides in from the left (bootstrap offcanvas-lg)
$navUser = nav_user();
$here = rtrim(strtok(current_path(), '?'), '/');
$adminLinks = [
    'admin'           => ['Dashboard', 'bi-grid-1x2-fill'],
    'admin/orders'    => ['Orders', 'bi-bag-fill'],
    'admin/inventory' => ['Inventory', 'bi-box-seam-fill'],
    'admin/customers' => ['Customers', 'bi-people-fill'],
    'admin/sales'     => ['Sales Report', 'bi-bar-chart-fill'],
];
// bell: new (pending) orders waiting for the owner
try {
    $bellCount = (int) db_value("SELECT count(*) FROM orders WHERE status = 'pending'");
} catch (Throwable $e) {
    $bellCount = 0;
}
// which menu item is lit: admin/<section>. categories lives under inventory
$section = explode('/', $here)[1] ?? '';
$section = ['' => 'admin', 'index.php' => 'admin', 'categories' => 'inventory', 'product_form.php' => 'inventory'][$section] ?? $section;
$isActive = fn (string $path): bool => $path === 'admin' ? $section === 'admin' : $path === 'admin/' . $section;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:wght@700&family=Poppins:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="admin-body">
<aside class="admin-side offcanvas-lg offcanvas-start" id="adminSide" tabindex="-1" aria-label="Admin menu">
    <div class="d-flex justify-content-end d-lg-none p-2">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSide" aria-label="Close menu"></button>
    </div>
    <a class="admin-brand" href="<?= url('admin/') ?>">
        <img src="<?= asset('img/brand/yarn-ball.png') ?>" alt="">
        <b>MimiGuru</b>
        <small>CRAFTS</small>
    </a>
    <nav class="admin-menu" aria-label="Admin">
        <?php foreach ($adminLinks as $path => [$label, $icon]): ?>
            <?php $active = $isActive($path); ?>
            <a class="admin-link<?= $active ? ' active' : '' ?>" href="<?= url($path === 'admin' ? 'admin/' : $path) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                <i class="bi <?= $icon ?>"></i><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
        <button type="button" class="admin-link" data-bs-toggle="modal" data-bs-target="#logoutModal">
            <i class="bi bi-box-arrow-right"></i><span>Logout</span>
        </button>
    </nav>
</aside>

<div class="admin-main">
    <header class="admin-top">
        <button type="button" class="admin-top-btn d-lg-none me-auto" data-bs-toggle="offcanvas" data-bs-target="#adminSide" aria-controls="adminSide" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <a class="admin-top-btn admin-bell" href="<?= url('admin/orders?status=pending') ?>"
           aria-label="<?= $bellCount ? $bellCount . ' new orders' : 'No new orders' ?>" title="<?= $bellCount ? $bellCount . ' new ' . ($bellCount === 1 ? 'order' : 'orders') : 'No new orders' ?>">
            <i class="bi bi-bell-fill"></i>
            <?php if ($bellCount): ?><span class="admin-bell-dot"></span><?php endif; ?>
        </a>
        <div class="dropdown">
            <button type="button" class="admin-avatar" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                <i class="bi bi-person-fill"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><span class="dropdown-item-text small text-body-secondary">Signed in as <?= e($navUser['username'] ?? 'admin') ?></span></li>
                <li><a class="dropdown-item" href="<?= url('') ?>"><i class="bi bi-shop me-2"></i>View shop</a></li>
                <li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#logoutModal"><i class="bi bi-box-arrow-right me-2"></i>Log out</button></li>
            </ul>
        </div>
    </header>

    <main class="admin-content">
        <?php foreach (take_flashes() as $flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : e($flash['type']) ?> alert-dismissible" role="status">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>
</div>

<!-- Log out? pop-up (Admin/6.png) -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered admin-pop-dialog">
        <form class="modal-content admin-pop" method="post" action="<?= url('logout') ?>">
            <?= csrf_field() ?>
            <h2 class="admin-pop-title" id="logoutTitle">Log out?</h2>
            <p class="mb-4">Are you sure you want to log out of the admin panel?</p>
            <div class="d-flex justify-content-end gap-3">
                <button type="button" class="btn btn-danger admin-pop-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn admin-pop-btn admin-pop-save">Log out</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

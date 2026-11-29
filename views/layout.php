<?php
// main layout, bootstrap 5 from the CDN + our app.css after it.
// restyle it based on the canva mockup, just keep the flash messages and the logout form (it needs to stay POST)
$navUser = nav_user();
$cartCount = cart_badge_count($navUser);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MimiGuru Crafts is a small handmade crochet business offering thoughtfully crafted and custom products for everyday use and gifts.">
    <title><?= e($title) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-md bg-white border-bottom">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= url('') ?>">MimiGuru Crafts</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
                <li class="nav-item"><a class="nav-link" href="<?= url('products') ?>">Products</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('cart') ?>">Cart<?php if ($cartCount > 0): ?> <span class="badge rounded-pill text-bg-warning"><?= $cartCount ?></span><?php endif; ?></a>
                </li>
                <?php if ($navUser): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('orders') ?>">My Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('profile') ?>">Profile</a></li>
                    <?php if (is_admin($navUser)): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= url('admin/') ?>">Admin</a></li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <form method="post" action="<?= url('logout') ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-link nav-link">Log out</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('login') ?>">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm" href="<?= url('register') ?>">Sign up</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4 flex-grow-1">
    <?php foreach (take_flashes() as $flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="border-top py-3 text-body-secondary small">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span>© <?= date('Y') ?> MimiGuru Crafts</span>
        <ul class="socials list-inline mb-0">
            <?php foreach (config('SOCIALS', []) as $name => $link): ?>
                <li class="list-inline-item"><a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($name) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

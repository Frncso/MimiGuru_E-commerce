<?php
// main layout. restyle it based on the canva mockup,
// just keep the flash messages and the logout form (it needs to stay POST)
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
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-row">
        <a class="brand" href="<?= url('') ?>">MimiGuru Crafts</a>
        <nav class="main-nav" aria-label="Main">
            <a href="<?= url('products') ?>">Products</a>
            <a href="<?= url('cart') ?>">Cart<?php if ($cartCount > 0): ?> <span class="badge"><?= $cartCount ?></span><?php endif; ?></a>
            <?php if ($navUser): ?>
                <a href="<?= url('orders') ?>">My Orders</a>
                <a href="<?= url('profile') ?>">Profile</a>
                <?php if (is_admin($navUser)): ?><a href="<?= url('admin/') ?>">Admin</a><?php endif; ?>
                <form method="post" action="<?= url('logout') ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-button">Log out</button>
                </form>
            <?php else: ?>
                <a href="<?= url('login') ?>">Log in</a>
                <a class="button button-small" href="<?= url('register') ?>">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container page">
    <?php foreach (take_flashes() as $flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-row">
        <span>© <?= date('Y') ?> MimiGuru Crafts</span>
        <ul class="socials">
            <?php foreach (config('SOCIALS', []) as $name => $link): ?>
                <li><a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($name) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</footer>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

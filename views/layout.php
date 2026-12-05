<?php
// main layout (from the canva mockup). bootstrap 5 + bootstrap icons from the CDN, then our app.css.
// views wrap their own content in a .container, so the home hero can go full width.
// keep the flash messages and the logout form (it needs to stay POST)
$navUser = nav_user();
$cartCount = cart_badge_count($navUser);
// red dot on Orders when something is waiting for the buyer to confirm
try {
    $ordersDot = $navUser ? orders_waiting_on_buyer((int) $navUser['id']) > 0 : false;
} catch (Throwable $e) {
    $ordersDot = false;
}
$here = strtok(current_path(), '?');
$section = explode('/', trim($here, '/'))[0];
// the login/register pages already show the form, so no pop-up there
$showAuthPopups = !$navUser && !in_array($section, ['login', 'register'], true);
// pages can pass 'description' to render(), everything else uses the shop blurb
$description = $description ?? 'MimiGuru Crafts is a small handmade crochet business offering thoughtfully crafted and custom products for everyday use and gifts.';
$navLinks = [
    ''         => 'Home',
    'products' => 'Products',
    'orders'   => 'Orders',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($description) ?>">
    <title><?= e($title) ?></title>
    <link rel="icon" href="<?= asset('img/icons/favicon-32.png') ?>" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="<?= asset('img/icons/apple-touch-icon.png') ?>">
    <!-- link preview on facebook, messenger, etc -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="MimiGuru Crafts">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e(site_url(strtok(current_path(), '?'))) ?>">
    <meta property="og:image" content="<?= e(site_url('assets/img/icons/og-image.jpg')) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:wght@700&family=Poppins:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <!-- lets app.css hide the product cards until they animate in (only when js runs and motion is ok) -->
    <?php // changing this script line? its sha256 is in the CSP header in vercel.json and .htaccess, update it there too ?>
    <script>if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('has-motion');</script>
</head>
<body class="d-flex flex-column min-vh-100">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header bg-white shadow-sm sticky-top">
    <nav class="navbar navbar-expand-lg container py-2">
        <a class="brand me-3" href="<?= url('') ?>">
            <img src="<?= asset('img/brand/yarn-ball.webp') ?>" alt="" width="294" height="280">
            <span class="brand-word"><b>MimiGuru</b><small>CRAFTS</small></span>
        </a>

        <div class="d-flex align-items-center gap-2 order-lg-last ms-auto ms-lg-3">
            <a class="icon-btn" href="<?= url('cart') ?>" data-cart-link aria-label="Cart, <?= $cartCount ?> items">
                <i class="bi bi-cart-fill"></i>
                <?php if ($cartCount > 0): ?><span class="count-dot"><?= $cartCount ?></span><?php endif; ?>
            </a>
            <?php if ($navUser): ?>
                <div class="dropdown">
                    <button class="icon-btn avatar" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account">
                        <i class="bi bi-person-fill"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><h6 class="dropdown-header">Hi, <?= e($navUser['first_name']) ?></h6></li>
                        <li><a class="dropdown-item" href="<?= url('profile') ?>">Profile</a></li>
                        <li><a class="dropdown-item" href="<?= url('orders') ?>">My orders</a></li>
                        <?php if (is_admin($navUser)): ?>
                            <li><a class="dropdown-item" href="<?= url('admin/') ?>">Admin</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= url('logout') ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item">Log out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php elseif ($showAuthPopups): ?>
                <button class="icon-btn avatar" type="button" data-bs-toggle="modal" data-bs-target="#loginModal" aria-label="Log in">
                    <i class="bi bi-person-fill"></i>
                </button>
            <?php else: ?>
                <a class="icon-btn avatar" href="<?= url('login') ?>" aria-label="Log in"><i class="bi bi-person-fill"></i></a>
            <?php endif; ?>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="mainNav">
            <div class="nav-pill d-flex flex-wrap flex-lg-nowrap align-items-center flex-grow-1">
                <form class="nav-search" method="get" action="<?= url('products') ?>" role="search">
                    <i class="bi bi-search"></i>
                    <input class="form-control" type="search" name="q" placeholder="Search product" aria-label="Search product" value="<?= e($_GET['q'] ?? '') ?>">
                </form>
                <ul class="navbar-nav flex-row flex-wrap ms-lg-auto gap-1">
                    <?php foreach ($navLinks as $path => $label): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $section === $path ? ' active' : '' ?>" href="<?= url($path) ?>"<?= $section === $path ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($path === 'orders' && $ordersDot): ?><span class="nav-dot"><span class="visually-hidden"> (needs your confirmation)</span></span><?php endif; ?></a>
                        </li>
                    <?php endforeach; ?>
                    <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main class="flex-grow-1" id="main">
    <?= $content ?>
</main>
<?php require APP_ROOT . '/views/_flashes.php'; ?>

<footer class="site-footer border-top bg-white py-4 small">
    <div class="container d-flex flex-wrap justify-content-between gap-3">
        <div id="about" class="footer-about">
            <p class="fw-semibold mb-1">MimiGuru Crafts</p>
            <p class="text-body-secondary mb-0">A small handmade crochet business offering thoughtfully crafted and custom products for everyday use and gifts.</p>
        </div>
        <div id="contact">
            <p class="fw-semibold mb-1">Message us</p>
            <ul class="list-inline mb-1">
                <?php foreach (config('SOCIALS', []) as $name => $link): ?>
                    <li class="list-inline-item"><a href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer"><?= e($name) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <p class="text-body-secondary mb-0">© <?= date('Y') ?> MimiGuru Crafts</p>
        </div>
    </div>
</footer>

<?php if ($showAuthPopups): ?>
    <?php $popupNext = $here; ?>
    <div class="modal fade" id="loginModal" tabindex="-1" aria-label="Log in">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-transparent">
                <?php $authErrors = []; $authOld = []; $authNext = $popupNext; $authId = 'popup-login'; $inModal = true; require APP_ROOT . '/views/auth/_login_card.php'; ?>
            </div>
        </div>
    </div>
    <div class="modal fade" id="registerModal" tabindex="-1" aria-label="Create an account">
        <div class="modal-dialog modal-dialog-centered modal-xl register-dialog">
            <div class="modal-content bg-transparent">
                <?php $authErrors = []; $authOld = []; $authNext = $popupNext; $authId = 'popup-register'; $inModal = true; require APP_ROOT . '/views/auth/_register_card.php'; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

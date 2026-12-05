<?php
// vars: $products, $categories, $filters {q, category_id, sort}
// cards come from the database, nothing is hardcoded here
$sorts = [
    'newest'       => 'Newest',
    'best_selling' => 'Best selling',
    'price_asc'    => 'Price: low to high',
    'price_desc'   => 'Price: high to low',
];
$isFiltered = ($filters['q'] ?? '') !== '' || !empty($filters['category_id']);
?>
<div class="container pt-3 pt-lg-4">
    <section class="shop-hero">
        <div class="shop-hero-text">
            <p class="shop-hero-tag">handmade with love</p>
            <h1 class="shop-hero-title">cozy crochet,<br>made just for you.</h1>
            <div class="showcase d-none d-sm-flex">
                <img src="<?= asset('img/brand/showcase-1.jpg') ?>" alt="Crochet tote bag">
                <img src="<?= asset('img/brand/showcase-2.jpg') ?>" alt="Frog bucket hat">
                <img src="<?= asset('img/brand/showcase-3.jpg') ?>" alt="Crochet tulip bouquet">
            </div>
        </div>
        <div class="shop-hero-bears" aria-hidden="true">
            <img src="<?= asset('img/brand/bear-watermelon-hat.webp') ?>" alt="" width="452" height="700">
            <img src="<?= asset('img/brand/bear-frog-hat.webp') ?>" alt="" width="478" height="822">
            <img src="<?= asset('img/brand/bear-lemon-hat.webp') ?>" alt="" width="419" height="690">
        </div>
    </section>

    <form class="shop-filters d-flex flex-wrap align-items-end gap-3 mt-4 mb-3" method="get" action="<?= url('products') ?>" data-auto-submit>
        <?php if (($filters['q'] ?? '') !== ''): ?>
            <input type="hidden" name="q" value="<?= e($filters['q']) ?>">
        <?php endif; ?>
        <i class="bi bi-sliders2 fs-3 text-primary" aria-hidden="true"></i>
        <div>
            <label class="form-label small mb-1" for="category_id">Category</label>
            <select class="form-select pill-select" id="category_id" name="category_id">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"<?= (int) ($filters['category_id'] ?? 0) === (int) $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label small mb-1" for="sort">Sort by</label>
            <select class="form-select pill-select" id="sort" name="sort">
                <?php foreach ($sorts as $value => $label): ?>
                    <option value="<?= $value ?>"<?= ($filters['sort'] ?? 'newest') === $value ? ' selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <noscript><button type="submit" class="btn btn-primary rounded-pill">Apply</button></noscript>
        <?php if ($isFiltered): ?>
            <a class="small ms-sm-auto" href="<?= url('products') ?>">Clear filters</a>
        <?php endif; ?>
    </form>

    <?php if (($filters['q'] ?? '') !== ''): ?>
        <p class="text-body-secondary">Results for "<?= e($filters['q']) ?>"</p>
    <?php endif; ?>

    <?php if (!$products): ?>
        <div class="shop-empty text-center py-5">
            <img src="<?= asset('img/brand/bear-hello.webp') ?>" alt="" width="120">
            <?php if ($isFiltered): ?>
                <h2 class="h4 mt-3">No products match that</h2>
                <p class="text-body-secondary mb-3">Try another word or category.</p>
                <a class="btn btn-primary rounded-pill" href="<?= url('products') ?>">Show all products</a>
            <?php else: ?>
                <h2 class="h4 mt-3">There are no products yet</h2>
                <p class="text-body-secondary mb-0">New handmade pieces are on the way. For custom orders, message us on <a href="<?= e(config('SOCIALS', [])['Facebook'] ?? '#contact') ?>" target="_blank" rel="noopener">Facebook</a>.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-6 g-3 mb-5" data-reveal-group>
            <?php foreach ($products as $product): ?>
                <?php
                $inStock = (int) $product['stock'] > 0;
                $popup = [
                    'id'          => (int) $product['id'],
                    'name'        => $product['name'],
                    'category'    => $product['category_name'] ?? 'MimiGuru Crafts',
                    'description' => (string) $product['description'],
                    'price'       => money($product['price']),
                    'stock'       => (int) $product['stock'],
                    'stockState'  => stock_state((int) $product['stock']),
                    'stockLabel'  => stock_label((int) $product['stock']),
                    'image'       => $product['image_url'] ?: asset('img/placeholder.svg'),
                ];
                ?>
                <div class="col">
                    <article class="shop-card h-100" data-state="<?= e($popup['stockState']) ?>">
                        <a class="shop-card-img" href="<?= url('products/' . (int) $product['id']) ?>" data-product-card data-product="<?= e(json_encode($popup)) ?>">
                            <img src="<?= e($popup['image']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                            <?php if ($popup['stockState'] !== 'in'): ?>
                                <span class="stock-tag" data-state="<?= e($popup['stockState']) ?>"><?= e($popup['stockState'] === 'out' ? 'Sold out' : $popup['stockLabel']) ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="shop-card-body">
                            <h3 class="shop-card-name text-truncate"><?= e($product['name']) ?></h3>
                            <p class="shop-card-cat text-truncate"><?= e($popup['category']) ?></p>
                            <form class="d-flex align-items-center gap-1" method="post" action="<?= url('actions/buy_now.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <span class="shop-card-price me-auto"><?= money($product['price']) ?></span>
                                <?php if ($inStock): ?>
                                    <button type="submit" class="btn btn-light btn-sm rounded-pill py-0 px-2">Buy now</button>
                                    <button type="submit" class="cart-mini" formaction="<?= url('actions/cart_add.php') ?>" data-ajax-cart aria-label="Add <?= e($product['name']) ?> to cart"><i class="bi bi-cart-fill"></i></button>
                                <?php else: ?>
                                    <span class="badge text-bg-light">Sold out</span>
                                <?php endif; ?>
                            </form>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="modal fade product-modal" id="productModal" tabindex="-1" aria-label="Product details">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content bg-transparent">
                    <?php
                    $product = ['id' => 0, 'name' => '', 'category_name' => '', 'description' => '', 'price' => '0', 'stock' => 1, 'image_url' => null];
                    $inModal = true;
                    require __DIR__ . '/_details.php';
                    ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

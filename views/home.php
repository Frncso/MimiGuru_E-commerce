<?php // vars: $bestSellers ?>
<section class="hero py-4 py-lg-5" data-intro>
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-4 d-none d-lg-block text-center">
                <img class="hero-bear" src="<?= asset('img/brand/bear-hello.webp') ?>" alt="Mimi, the MimiGuru bear" width="444" height="659" fetchpriority="high">
            </div>
            <div class="col-lg-8">
                <div class="hero-panel p-4 p-md-5 pe-md-0">
                    <p class="hero-tagline">Make it come to life</p>
                    <h1 class="hero-title">MimiGuru<br>Crafts</h1>
                    <p class="hero-copy">a small handmade crochet business offering thoughtfully crafted and custom products for everyday use and gifts.</p>
                    <img class="hero-yarn" src="<?= asset('img/brand/yarn-ball.webp') ?>" alt="" width="294" height="280">
                </div>
                <a class="btn btn-primary rounded-pill hero-cta mt-3" href="<?= url('products') ?>">View Products</a>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <h2 class="section-title mb-3">Best sellers</h2>
    <?php if (!$bestSellers): ?>
        <p class="text-body-secondary">Our best sellers show up here once the first orders are in. <a href="<?= url('products') ?>">Browse all products</a></p>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4" data-reveal-group>
            <?php foreach ($bestSellers as $product): ?>
                <div class="col">
                    <a class="card product-card h-100" href="<?= url('products/' . (int) $product['id']) ?>">
                        <img class="card-img-top" src="<?= e($product['image_url'] ?: asset('img/placeholder.svg')) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                        <div class="card-footer d-flex justify-content-between align-items-center gap-2">
                            <span class="text-truncate"><?= e($product['name']) ?></span>
                            <span class="fw-semibold text-nowrap"><?= money($product['price']) ?></span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

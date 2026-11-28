<?php /** Vars: $bestSellers (product rows). Owner: front-end. Placeholder until the mock-up lands. */ ?>
<section class="hero">
    <h1>MimiGuru Crafts</h1>
    <p>Handmade crafts, made to order. <!-- TODO(front-end): intro, bear mascot, logo from the docs --></p>
    <a class="button" href="<?= url('products') ?>">See Products</a>
</section>

<section>
    <h2>Best Sellers</h2>
    <?php if (!$bestSellers): ?>
        <p class="muted">Best sellers will show here once products are in.</p>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($bestSellers as $product): ?>
                <a class="product-card" href="<?= url('products/' . (int) $product['id']) ?>">
                    <img src="<?= e($product['image_url'] ?: asset('img/placeholder.svg')) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                    <span class="product-name"><?= e($product['name']) ?></span>
                    <span class="product-price"><?= money($product['price']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php // vars: $bestSellers. placeholder for now, replace with the mockup ?>
<section class="py-4 py-md-5">
    <h1 class="display-5 fw-bold">MimiGuru Crafts</h1>
    <p class="lead">Handmade crafts, made to order. <!-- TODO(FE): intro, bear mascot, logo --></p>
    <a class="btn btn-primary btn-lg" href="<?= url('products') ?>">See Products</a>
</section>

<section>
    <h2 class="h4 mb-3">Best Sellers</h2>
    <?php if (!$bestSellers): ?>
        <p class="text-body-secondary">Best sellers will show here once products are in.</p>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            <?php foreach ($bestSellers as $product): ?>
                <div class="col">
                    <a class="card product-card h-100" href="<?= url('products/' . (int) $product['id']) ?>">
                        <img class="card-img-top" src="<?= e($product['image_url'] ?: asset('img/placeholder.svg')) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                        <div class="card-body">
                            <div class="fw-semibold"><?= e($product['name']) ?></div>
                            <div class="text-primary fw-bold"><?= money($product['price']) ?></div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

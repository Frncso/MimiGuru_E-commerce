<?php
// vars: $items (cart lines), $total, $isGuest
// qty +/- saves right away through actions/cart_update.php (app.js), the Update button is for no-js
$itemCount = array_sum(array_column($items, 'qty'));
?>
<div class="container py-4 py-lg-5">
    <h1 class="page-title mb-4">Shopping Cart</h1>

    <?php if (!$items): ?>
        <div class="cart-box text-center py-5">
            <img src="<?= asset('img/brand/bear-notes.webp') ?>" alt="" width="150">
            <h2 class="h4 mt-3">Your cart is empty</h2>
            <p class="text-body-secondary">Add something cozy and it'll show up here.</p>
            <a class="btn btn-primary rounded-pill px-4" href="<?= url('products') ?>">Browse products</a>
        </div>
    <?php else: ?>
        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="cart-box">
                    <div class="cart-head d-none d-md-grid">
                        <span>Product</span><span class="text-center">Quantity</span><span class="text-center">Total</span><span class="text-center">Action</span>
                    </div>
                    <?php foreach ($items as $item): ?>
                        <?php $problem = !$item['is_active'] ? 'No longer available' : ((int) $item['stock'] < (int) $item['qty'] ? 'Only ' . (int) $item['stock'] . ' left' : ''); ?>
                        <div class="cart-line" data-cart-line="<?= (int) $item['product_id'] ?>">
                            <a class="d-flex align-items-center gap-3 text-reset text-decoration-none" href="<?= url('products/' . (int) $item['product_id']) ?>">
                                <img class="cart-thumb" src="<?= e($item['image_url'] ?: asset('img/placeholder.svg')) ?>" alt="">
                                <span>
                                    <span class="cart-name d-block"><?= e($item['name']) ?></span>
                                    <span class="small text-body-secondary d-block"><?= money($item['unit_price']) ?> each</span>
                                    <?php if ($item['buyer_note'] !== ''): ?>
                                        <span class="small d-block">Note: <?= e($item['buyer_note']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($problem): ?>
                                        <span class="small text-danger fw-semibold d-block"><?= $problem ?></span>
                                    <?php endif; ?>
                                </span>
                            </a>

                            <form class="text-md-center" method="post" action="<?= url('actions/cart_update.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                <div class="qty-stepper" data-qty-stepper data-cart-qty>
                                    <button type="button" data-step="-1" aria-label="Less">-</button>
                                    <input type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= max(1, (int) $item['stock']) ?>" aria-label="Quantity">
                                    <button type="button" data-step="1" aria-label="More">+</button>
                                </div>
                                <noscript><button type="submit" class="btn btn-link btn-sm">Update</button></noscript>
                            </form>

                            <span class="cart-total text-md-center fw-semibold" data-line-total><?= money($item['line_total']) ?></span>

                            <form class="text-md-center" method="post" action="<?= url('actions/cart_remove.php') ?>" data-confirm="Remove <?= e($item['name']) ?> from your cart?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                <button type="submit" class="cart-remove" aria-label="Remove <?= e($item['name']) ?>"><i class="bi bi-trash3-fill"></i></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="cart-box cart-summary">
                    <h2 class="summary-title">Order Summary</h2>
                    <p class="d-flex justify-content-between mb-2"><span>Total items:</span><span data-cart-count><?= (int) $itemCount ?></span></p>
                    <p class="d-flex justify-content-between mb-4"><span>Total:</span><span class="fw-semibold" data-cart-total><?= money($total) ?></span></p>
                    <?php if ($isGuest): ?>
                        <button type="button" class="btn btn-primary w-100 fs-5" data-bs-toggle="modal" data-bs-target="#loginModal">Check Out</button>
                        <p class="small text-body-secondary text-center mt-2 mb-0">Sign in first so we can save your order.</p>
                    <?php else: ?>
                        <a class="btn btn-primary w-100 fs-5" href="<?= url('checkout') ?>">Check Out</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

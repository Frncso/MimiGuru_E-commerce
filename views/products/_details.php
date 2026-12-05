<?php
// product details card from the mockup. used by /products/{id} (show.php) and the pop-up on /products.
// in the pop-up, app.js fills the data-fill parts from the card that was clicked
// needs: $product, $inModal
// color picker + thumbnail strip from the mockup aren't in the database yet, so they're left out
$inStock = (int) $product['stock'] > 0;
?>
<div class="product-sheet p-3 p-md-4 mx-auto">
    <?php if ($inModal): ?>
        <button type="button" class="auth-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <?php else: ?>
        <a class="auth-close" href="<?= url('products') ?>" aria-label="Back to products"><i class="bi bi-x-lg"></i></a>
    <?php endif; ?>
    <div class="row g-4 align-items-start">
        <div class="col-md-5">
            <div class="product-photo">
                <img data-fill="image" src="<?= e($product['image_url'] ?: asset('img/placeholder.svg')) ?>" alt="<?= e($product['name']) ?>">
            </div>
        </div>
        <div class="col-md-7">
            <p class="small text-body-secondary mb-1" data-fill="category"><?= e($product['category_name'] ?? 'MimiGuru Crafts') ?></p>
            <<?= $inModal ? 'h2' : 'h1' ?> class="product-title mb-2" data-fill="name"><?= e($product['name']) ?></<?= $inModal ? 'h2' : 'h1' ?>>
            <p class="mb-2 product-desc" data-fill="description"><?= e($product['description']) ?></p>
            <p class="product-price mb-1" data-fill="price"><?= money($product['price']) ?></p>
            <p class="stock-note mb-3" data-fill="stock" data-state="<?= e(stock_state((int) $product['stock'])) ?>">
                <?= e(stock_label((int) $product['stock'])) ?>
            </p>

            <form method="post" action="<?= url('actions/cart_add.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>" data-fill="id">

                <label class="form-label" for="buyer_note<?= $inModal ? '_popup' : '' ?>">Buyer's note</label>
                <textarea class="form-control mb-3" id="buyer_note<?= $inModal ? '_popup' : '' ?>" name="buyer_note" maxlength="300" placeholder="Add any notes for the seller, like color or size"></textarea>

                <div class="d-flex flex-wrap align-items-center justify-content-md-end gap-2">
                    <div class="qty-stepper" data-qty-stepper>
                        <button type="button" data-step="-1" aria-label="Less">-</button>
                        <input type="number" name="qty" value="1" min="1" max="<?= max(1, (int) $product['stock']) ?>" aria-label="Quantity" data-fill="qty">
                        <button type="button" data-step="1" aria-label="More">+</button>
                    </div>
                    <button type="submit" class="btn btn-primary" data-fill="buy" data-ajax-cart<?= $inStock ? '' : ' disabled' ?>>Add to cart</button>
                    <button type="submit" class="btn btn-warning" formaction="<?= url('actions/buy_now.php') ?>" data-fill="buy"<?= $inStock ? '' : ' disabled' ?>>Buy now</button>
                </div>
            </form>
        </div>
    </div>
</div>

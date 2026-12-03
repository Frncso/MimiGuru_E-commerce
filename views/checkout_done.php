<?php
// vars: $order (with items), $paymentQr. the "Order placed!" card (User/checkout (4).png)
$id = (int) $order['id'];
$itemText = implode('; ', array_map(fn ($i) => $i['product_name'] . ' × ' . (int) $i['qty'], $order['items']));
?>
<div class="container py-4 py-lg-5">
    <h1 class="page-title text-center mb-3">Checkout</h1>
    <hr class="track-rule mb-4">

    <section class="placed-card mx-auto">
        <h2 class="placed-title">Order placed! <span aria-hidden="true">🎉</span></h2>
        <p class="placed-sub">Thank you for shopping with MimiGuru Crafts.</p>

        <dl class="placed-list">
            <div><dt>Order no.</dt><dd>#<?= e(order_code($id)) ?></dd></div>
            <div><dt>Status</dt><dd><span class="placed-pill"><?= e(order_status_label($order['status'])) ?></span></dd></div>
            <div><dt>Placed</dt><dd><?= e(nice_date($order['placed_at'])) ?></dd></div>
            <div><dt>Items</dt><dd><?= e($itemText) ?></dd></div>
            <div><dt>Fulfillment</dt><dd><?= e(FULFILLMENT_TYPES[$order['fulfillment']] ?? $order['fulfillment']) ?></dd></div>
            <?php if ($order['fulfillment'] === 'delivery'): ?>
                <div><dt>Deliver to</dt><dd><?= e($order['address_text']) ?></dd></div>
            <?php endif; ?>
            <div><dt>Payment</dt><dd><?= $order['payment_method'] === 'ewallet' ? 'E-Wallet' : 'Cash on Pickup' ?>
                <?php if ($order['payment_ref']): ?><br><small>Ref no. <?= e($order['payment_ref']) ?></small><?php endif; ?></dd></div>
            <div><dt>Total</dt><dd><?= money($order['total']) ?></dd></div>
        </dl>

        <p class="placed-hint">
            <?= $order['payment_method'] === 'ewallet'
                ? "We'll check your payment, then start making your order. You can follow it on My Orders."
                : 'Bring ' . e(money($order['total'])) . " in cash when you pick it up. We'll let you know when it's ready." ?>
        </p>

        <a class="btn placed-done w-100" href="<?= url('orders#order-' . $id) ?>">Done</a>
    </section>
</div>

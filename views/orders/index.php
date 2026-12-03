<?php
// vars: $orders (each with items + actions), $facebookUrl
// from the "Orders ..." mockups: an olive tracker card on top, then the items table, one pair per order
$stepLabels = [
    'delivery' => ['pending' => 'Pending', 'preparing' => 'Preparing', 'out_for_delivery' => 'Out for Delivery', 'completed' => 'Completed'],
    'pickup'   => ['pending' => 'Pending', 'preparing' => 'Preparing', 'ready_for_pickup' => 'Ready for Pickup', 'completed' => 'Completed'],
];
?>
<div class="container py-4 py-lg-5">
    <h1 class="page-title text-center mb-3">Order Tracking</h1>
    <hr class="track-rule">

    <?php if (!$orders): ?>
        <div class="cart-box text-center py-5">
            <img src="<?= asset('img/brand/bear-notes.png') ?>" alt="" width="150">
            <h2 class="h4 mt-3">No orders yet</h2>
            <p class="text-body-secondary">When you place an order, you can follow it here, from pending to your doorstep.</p>
            <a class="btn btn-primary rounded-pill px-4" href="<?= url('products') ?>">Browse products</a>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
        <?php
        $steps = $stepLabels[$order['fulfillment']];
        $keys = array_keys($steps);
        $cancelled = $order['status'] === 'cancelled';
        $at = $cancelled ? -1 : array_search($order['status'], $keys, true);
        $isDone = $order['status'] === 'completed';
        $waiting = in_array($order['status'], ['out_for_delivery', 'ready_for_pickup'], true);
        ?>
        <section class="track-order mb-5" id="order-<?= (int) $order['id'] ?>" aria-label="Order <?= e(order_code($order['id'])) ?>">
            <div class="track-card<?= $cancelled ? ' is-cancelled' : '' ?>">
                <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-4">
                    <h2 class="track-title">Order #<?= e(order_code($order['id'])) ?> · <?= e(FULFILLMENT_TYPES[$order['fulfillment']]) ?></h2>
                    <span class="small">Placed <?= e(nice_date($order['placed_at'], 'M j, Y')) ?></span>
                </div>

                <?php if ($cancelled): ?>
                    <p class="track-cancelled mb-0"><i class="bi bi-x-circle me-2" aria-hidden="true"></i>Cancelled</p>
                <?php else: ?>
                    <ol class="tracker" aria-label="Order progress">
                        <?php foreach ($keys as $i => $key): ?>
                            <?php $state = ($i < $at || $isDone) ? 'done' : ($i === $at ? 'now' : 'todo'); ?>
                            <li class="tracker-step is-<?= $state ?>"<?= $state === 'now' ? ' aria-current="step"' : '' ?>>
                                <span class="tracker-dot"><?php if ($state === 'done'): ?><i class="bi bi-check-lg" aria-hidden="true"></i><?php endif; ?></span>
                                <span class="tracker-label"><?= e($steps[$key]) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <div class="track-foot">
                    <p class="mb-0">
                        <?php if ($cancelled): ?>
                            This order was cancelled, so nothing will be made or sent.
                        <?php elseif ($order['status'] === 'pending'): ?>
                            We've received your order and will start on it soon.
                        <?php elseif ($order['status'] === 'preparing'): ?>
                            Your order is being handcrafted with care.
                        <?php elseif ($waiting): ?>
                            <?= $order['status'] === 'out_for_delivery' ? 'Your order is on its way. Please confirm once you\'ve received it.' : 'Your order is ready for pickup. Please confirm once you have it.' ?>
                            <?php $days = order_days_left($order); ?>
                            <b class="track-hint">Auto-completes in <?= $days ?> <?= $days === 1 ? 'day' : 'days' ?>.</b>
                        <?php else: ?>
                            Thanks for confirming! Enjoyed your order? Tell your friends about MimiGuru Crafts.
                        <?php endif; ?>
                    </p>

                    <?php if (in_array('cancelled', $order['actions'], true)): ?>
                        <form method="post" action="<?= url('actions/order_cancel.php') ?>" data-confirm="Cancel order <?= e(order_code($order['id'])) ?>? This can't be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <button type="submit" class="btn track-btn"><?= e(order_action_label('cancelled', 'customer')) ?></button>
                        </form>
                    <?php elseif (in_array('completed', $order['actions'], true)): ?>
                        <form method="post" action="<?= url('actions/order_received.php') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <button type="submit" class="btn track-btn">Confirm order received</button>
                        </form>
                    <?php elseif ($isDone): ?>
                        <a class="btn track-btn track-btn--fb" href="<?= e($facebookUrl) ?>" target="_blank" rel="noopener">Share us on Facebook</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="track-items">
                <div class="track-head d-none d-md-grid">
                    <span>Product</span><span class="text-center">Note</span><span class="text-center">Quantity</span><span class="text-center">Total</span>
                </div>
                <div class="track-body">
                    <?php foreach ($order['items'] as $item): ?>
                        <div class="track-line">
                            <a class="d-flex align-items-center gap-3 text-reset text-decoration-none" href="<?= url('products/' . (int) $item['product_id']) ?>">
                                <img class="track-thumb" src="<?= e(($item['image_url'] ?? null) ?: asset('img/placeholder.svg')) ?>" alt="">
                                <span>
                                    <span class="track-name d-block"><?= e($item['product_name']) ?></span>
                                    <span class="track-sub d-block">MimiGuru</span>
                                </span>
                            </a>
                            <span class="text-md-center"><span class="d-md-none text-body-secondary">Note: </span><?= $item['buyer_note'] !== '' ? e($item['buyer_note']) : '<span class="text-body-secondary">-</span>' ?></span>
                            <span class="text-md-center"><span class="d-md-none text-body-secondary">Qty: </span><?= (int) $item['qty'] ?></span>
                            <span class="text-end text-md-center fw-medium"><?= money($item['line_total']) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <div class="track-total d-flex flex-wrap justify-content-between align-items-end gap-3">
                        <p class="small text-body-secondary mb-0">
                            <?php if ($order['fulfillment'] === 'delivery'): ?>
                                Deliver to <?= e($order['recipient_name']) ?>, <?= e($order['address_text']) ?>
                            <?php else: ?>
                                Pickup by <?= e($order['recipient_name']) ?>
                            <?php endif; ?>
                            <br><?= e(PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method']) ?><?= $order['payment_ref'] ? ' · Ref ' . e($order['payment_ref']) : '' ?>
                            <?php if ($order['status'] !== 'cancelled'): ?>
                                · <?= ($order['payment_status'] ?? 'unpaid') === 'paid' ? 'Paid' : ($order['payment_method'] === 'ewallet' ? 'Payment being checked' : 'Pay at pickup') ?>
                            <?php endif; ?>
                        </p>
                        <p class="mb-0 ms-auto"><span class="me-3">Order Total:</span><?= money($order['total']) ?></p>
                    </div>
                </div>
            </div>
        </section>
    <?php endforeach; ?>
</div>

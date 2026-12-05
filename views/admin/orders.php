<?php
// vars: $orders (with customer info, items, actions), $statusFilter, $paymentFilter, $openId,
//       $counts [status => n], $unpaidCount, $refundDueCount
// which buttons show comes from includes/states.php (order_next_statuses, order_payment_moves)
// rows open/close with app.js ([data-order-toggle]). without js, ?open=ID opens one
$pills = ['' => 'All'] + ORDER_STATUSES;
$back = 'admin/orders' . ($statusFilter ? '?status=' . $statusFilter : ($paymentFilter ? '?payment=' . $paymentFilter : ''));
?>
<h1 class="admin-title">Orders</h1>
<p class="admin-sub">Click an order to see details and update its status.</p>

<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter orders">
    <?php foreach ($pills as $key => $label): ?>
        <?php $active = $paymentFilter === null && (string) $statusFilter === $key; ?>
        <a class="filter-pill<?= $active ? ' active' : '' ?>" href="<?= url('admin/orders' . ($key !== '' ? '?status=' . $key : '')) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <?= $label ?><?php if ($key !== ''): ?><small>(<?= (int) ($counts[$key] ?? 0) ?>)</small><?php endif; ?>
        </a>
    <?php endforeach; ?>
    <a class="filter-pill<?= $paymentFilter === 'unpaid' ? ' active' : '' ?>" href="<?= url('admin/orders?payment=unpaid') ?>"<?= $paymentFilter === 'unpaid' ? ' aria-current="page"' : '' ?>>
        <i class="bi bi-cash-coin me-1"></i>Unpaid<small>(<?= (int) $unpaidCount ?>)</small>
    </a>
    <?php if ($refundDueCount > 0 || $paymentFilter === 'refund_due'): ?>
        <a class="filter-pill filter-pill--alert<?= $paymentFilter === 'refund_due' ? ' active' : '' ?>" href="<?= url('admin/orders?payment=refund_due') ?>"<?= $paymentFilter === 'refund_due' ? ' aria-current="page"' : '' ?>>
            <i class="bi bi-arrow-counterclockwise me-1"></i>Refund due<small>(<?= (int) $refundDueCount ?>)</small>
        </a>
    <?php endif; ?>
</nav>

<section class="admin-card p-2 p-md-3">
    <?php if (!$orders): ?>
        <p class="text-center text-body-secondary py-5 mb-0">No orders here yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="admin-table admin-table--stack">
                <thead>
                <tr><th>Order #</th><th>Customer</th><th>Date</th><th>Fulfillment</th><th>Total</th><th>Status</th><th><span class="visually-hidden">Details</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <?php
                    $id = (int) $o['id'];
                    $open = $openId === $id;
                    $notes = array_values(array_filter(array_map(fn ($i) => trim($i['buyer_note']), $o['items'])));
                    $payState = order_payment_state($o);
                    $payTone = PAYMENT_STATES[$payState]['tone'];
                    ?>
                    <tr class="order-row<?= $open ? ' is-open' : '' ?>" id="order-<?= $id ?>" data-order-toggle="<?= $id ?>" data-state="<?= e($o['status']) ?>" data-payment-state="<?= e($payState) ?>">
                        <td data-label="Order" class="nowrap"><b>#<?= e(order_code($id)) ?></b></td>
                        <td data-label="Customer"><?= e($o['customer_name']) ?></td>
                        <td data-label="Date" class="nowrap"><?= e(nice_date($o['placed_at'], 'M j, Y')) ?></td>
                        <td data-label="Fulfillment"><?= e(FULFILLMENT_TYPES[$o['fulfillment']] ?? $o['fulfillment']) ?></td>
                        <td data-label="Total"><?= money_short($o['total']) ?>
                            <?php if (in_array($payState, ['checking', 'pay_at_pickup', 'refund_due'], true)): ?><span class="pill pill-sm pay-<?= e($payTone) ?> ms-1"><?= e(order_payment_label($o, 'admin')) ?></span><?php endif; ?>
                        </td>
                        <td><span class="pill st-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
                        <td class="text-end">
                            <a class="order-caret" href="<?= url('admin/orders?' . http_build_query(array_filter(['status' => $statusFilter, 'payment' => $paymentFilter, 'open' => $open ? null : $id])) . '#order-' . $id) ?>"
                               aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="order-detail-<?= $id ?>" aria-label="Details for order <?= e(order_code($id)) ?>">
                                <i class="bi bi-caret-down-fill"></i>
                            </a>
                        </td>
                    </tr>
                    <tr class="order-detail<?= $open ? '' : ' d-none' ?>" id="order-detail-<?= $id ?>">
                        <td colspan="7">
                            <div class="order-detail-box">
                                <div class="row g-4">
                                    <div class="col-lg-5">
                                        <h3>Items</h3>
                                        <?php foreach ($o['items'] as $item): ?>
                                            <div class="d-flex justify-content-between gap-3 mb-1">
                                                <span><?= e($item['product_name']) ?> x<?= (int) $item['qty'] ?></span>
                                                <span><?= money_short($item['line_total']) ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                        <h3 class="mt-3"><?= $o['fulfillment'] === 'delivery' ? 'Deliver to' : 'Pickup' ?></h3>
                                        <p class="mb-1"><?= e($o['recipient_name']) ?> · <?= e($o['phone']) ?></p>
                                        <p class="mb-0"><?= $o['fulfillment'] === 'delivery' ? e($o['address_text']) : 'Picks up at the shop' ?></p>
                                        <?php if ($o['delivery_notes'] !== ''): ?>
                                            <p class="small mt-1 mb-0">Delivery notes: <?= e($o['delivery_notes']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-lg-4">
                                        <h3>Buyer's note</h3>
                                        <div class="note-box mb-3"><?= $notes ? nl2br(e(implode("\n", $notes))) : '<span class="text-body-secondary">No note</span>' ?></div>

                                        <h3>Payment</h3>
                                        <p class="mb-1">
                                            <?= e(PAYMENT_METHODS[$o['payment_method']] ?? $o['payment_method']) ?>
                                            <span class="pill pill-sm pay-<?= e($payTone) ?> ms-1"><?= e(order_payment_label($o, 'admin')) ?></span>
                                        </p>
                                        <?php if ($o['payment_ref']): ?>
                                            <p class="mb-2">Ref no. <b class="user-select-all"><?= e($o['payment_ref']) ?></b><?php if ($payState === 'checking'): ?><br><span class="small">Check your e-wallet for <?= money($o['total']) ?> with this ref no.</span><?php endif; ?></p>
                                        <?php endif; ?>
                                        <?php if ($payState === 'refund_due'): ?>
                                            <p class="small mb-2">This order was cancelled after it was paid. Send <?= money($o['total']) ?> back to the buyer, then mark it refunded.</p>
                                        <?php endif; ?>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php foreach (order_payment_moves($o) as $payTo): ?>
                                                <form method="post" action="<?= url('actions/admin/order_payment.php') ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="order_id" value="<?= $id ?>">
                                                    <input type="hidden" name="from" value="<?= e($o['payment_status']) ?>">
                                                    <input type="hidden" name="to" value="<?= e($payTo) ?>">
                                                    <input type="hidden" name="back" value="<?= e($back) ?>">
                                                    <button type="submit" class="btn btn-sm <?= $payTo === 'unpaid' ? 'btn-admin-outline' : 'btn-admin' ?>"
                                                        <?= $payTo === 'unpaid' ? 'data-confirm="Mark ' . e(order_code($id)) . ' as unpaid again?"' : '' ?>>
                                                        <?= e(order_payment_action_label($payTo, $o)) ?>
                                                    </button>
                                                </form>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="col-lg-3">
                                        <h3>Update status</h3>
                                        <?php if ($o['actions']): ?>
                                            <form method="post" action="<?= url('actions/admin/order_status.php') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="order_id" value="<?= $id ?>">
                                                <input type="hidden" name="from" value="<?= e($o['status']) ?>">
                                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                                <label class="visually-hidden" for="to-<?= $id ?>">New status</label>
                                                <select class="form-select admin-select mb-3" id="to-<?= $id ?>" name="to">
                                                    <option value="" selected><?= e(order_status_label($o['status'])) ?> (now)</option>
                                                    <?php foreach ($o['actions'] as $to): ?>
                                                        <option value="<?= e($to) ?>"><?= e(order_status_label($to)) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-admin">Save status</button>
                                            </form>
                                            <?php if (order_is_waiting_on_buyer($o)): ?>
                                                <p class="small mt-2 mb-0">The buyer confirms when they have it, or it completes by itself after <?= AUTO_COMPLETE_DAYS ?> days.</p>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="mb-0"><span class="pill st-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></p>
                                            <p class="small mt-2 mb-0">Nothing left to do on this order.</p>
                                        <?php endif; ?>
                                        <p class="small text-body-secondary mt-3 mb-0">Placed <?= e(nice_date($o['placed_at'])) ?><br><?= e($o['customer_email']) ?></p>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

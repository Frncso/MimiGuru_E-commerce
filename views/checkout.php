<?php
// vars: $items (cart lines), $total, $mode 'cart' or 'buy_now', $addresses, $user, $paymentQr {url, fixed_amount},
//       $pickupAddress, $errors, $old
// one big form (#checkoutForm). the qty and trash buttons in cart mode belong to their own little forms
// at the bottom (form="..."), because forms can't be inside forms.
// app.js shows/hides the parts with data-show-when (ex. the address only for delivery, the QR only for e-wallet)
$itemCount = array_sum(array_column($items, 'qty'));
$useNew = $old['address_id'] === 'new' || !$addresses;
$hidden = fn (string $field, string $value) => $old[$field] === $value ? '' : ' d-none';
$err = fn (string $key) => isset($errors[$key]) ? '<div class="checkout-error">' . e($errors[$key]) . '</div>' : '';
$na = $old['new_address'];
?>
<div class="container py-4 py-lg-5">
    <h1 class="page-title text-center mb-3">Checkout</h1>
    <hr class="track-rule mb-4">

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <b>Your order wasn't placed yet.</b> <?= e(reset($errors)) ?>
        </div>
    <?php endif; ?>

    <form id="checkoutForm" method="post" action="<?= url('checkout' . ($mode === 'buy_now' ? '?mode=buy_now' : '')) ?>" novalidate data-checkout data-unit="<?= $mode === 'buy_now' ? e($items[0]['unit_price']) : '' ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="mode" value="<?= e($mode) ?>">

        <div class="row g-4 align-items-start">
            <div class="col-lg-8 d-grid gap-4">
                <!-- Review Items -->
                <section class="checkout-card">
                    <h2 class="checkout-title">Review Items</h2>
                    <div class="checkout-head d-none d-md-grid"><span>Product</span><span>Unit price</span><span class="text-center">Qty</span><span>Total</span><span></span></div>
                    <?php foreach ($items as $item): ?>
                        <?php $pid = (int) $item['product_id']; ?>
                        <div class="checkout-line" data-cart-line="<?= $pid ?>">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <img class="checkout-thumb" src="<?= e($item['image_url'] ?: asset('img/placeholder.svg')) ?>" alt="">
                                <div class="min-w-0">
                                    <div class="checkout-name"><?= e($item['name']) ?></div>
                                    <?php if ($item['buyer_note'] !== ''): ?><div class="checkout-note">Note: <?= e($item['buyer_note']) ?></div><?php endif; ?>
                                </div>
                            </div>
                            <span><span class="d-md-none opacity-75">Unit price: </span><?= money_short($item['unit_price']) ?></span>
                            <div class="text-md-center">
                                <?php if ($mode === 'cart'): ?>
                                    <div class="qty-stepper qty-stepper--dark" data-qty-stepper data-cart-qty>
                                        <button type="button" data-step="-1" aria-label="Less">-</button>
                                        <input type="number" form="qty-<?= $pid ?>" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= max(1, (int) $item['stock']) ?>" aria-label="Quantity of <?= e($item['name']) ?>">
                                        <button type="button" data-step="1" aria-label="More">+</button>
                                    </div>
                                <?php else: ?>
                                    <div class="qty-stepper qty-stepper--dark" data-qty-stepper data-buynow-qty>
                                        <button type="button" data-step="-1" aria-label="Less">-</button>
                                        <input type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= max(1, (int) $item['stock']) ?>" aria-label="Quantity of <?= e($item['name']) ?>">
                                        <button type="button" data-step="1" aria-label="More">+</button>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <span class="fw-semibold" data-line-total><?= money($item['line_total']) ?></span>
                            <span class="text-end">
                                <?php if ($mode === 'cart'): ?>
                                    <button type="submit" form="rm-<?= $pid ?>" class="checkout-remove" aria-label="Remove <?= e($item['name']) ?>"><i class="bi bi-trash3-fill"></i></button>
                                <?php else: ?>
                                    <a class="checkout-remove" href="<?= url('products') ?>" aria-label="Cancel buy now"><i class="bi bi-trash3-fill"></i></a>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                    <?= $err('items') ?>
                </section>

                <!-- Fulfillment -->
                <section class="checkout-card">
                    <h2 class="checkout-title">Fulfillment</h2>
                    <div class="row g-3 mb-2" role="radiogroup" aria-label="Pickup or delivery">
                        <div class="col-sm-6">
                            <label class="choice-card">
                                <input type="radio" name="fulfillment" value="pickup"<?= $old['fulfillment'] === 'pickup' ? ' checked' : '' ?>>
                                <span><b>Pickup</b><small>Collect your order from our shop</small></span>
                            </label>
                        </div>
                        <div class="col-sm-6">
                            <label class="choice-card">
                                <input type="radio" name="fulfillment" value="delivery"<?= $old['fulfillment'] === 'delivery' ? ' checked' : '' ?>>
                                <span><b>Delivery</b><small>We'll deliver to your address</small></span>
                            </label>
                        </div>
                    </div>
                    <?= $err('fulfillment') ?>

                    <div class="pickup-note mt-3<?= $hidden('fulfillment', 'pickup') ?>" data-show-when="fulfillment=pickup">
                        Pickup location: <?= e($pickupAddress) ?>. We'll let you know once your order is ready.
                    </div>

                    <div class="<?= trim($hidden('fulfillment', 'delivery')) ?>" data-show-when="fulfillment=delivery">
                        <h2 class="checkout-title mt-4 mb-0">Delivery address</h2>
                        <p class="checkout-sub">Pick from your address book or enter a new one.</p>

                        <div class="d-grid gap-3" role="radiogroup" aria-label="Delivery address">
                            <?php foreach ($addresses as $a): ?>
                                <label class="choice-card choice-card--wide">
                                    <input type="radio" name="address_id" value="<?= (int) $a['id'] ?>"<?= $old['address_id'] === (string) $a['id'] ? ' checked' : '' ?>>
                                    <span>
                                        <b><?= e($a['recipient_name']) ?><?php if ($a['is_default']): ?> <em class="choice-tag">Default</em><?php endif; ?></b>
                                        <small><?= e(address_to_text($a)) ?> · <?= e($a['phone']) ?></small>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                            <label class="choice-card choice-card--wide">
                                <input type="radio" name="address_id" value="new"<?= $useNew ? ' checked' : '' ?>>
                                <span><b>Enter a new address</b><small>Type in a different delivery address</small></span>
                            </label>
                        </div>
                        <?= $err('address_id') ?>

                        <div class="checkout-fields mt-4<?= $useNew ? '' : ' d-none' ?>" data-show-when="address_id=new">
                            <div class="mb-3">
                                <label class="form-label" for="na-name">Full name</label>
                                <input class="form-control" id="na-name" name="new_address[recipient_name]" maxlength="100" value="<?= e($na['recipient_name']) ?>" placeholder="Juan Dela Cruz" autocomplete="name">
                                <?= $err('new_address.recipient_name') ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="na-phone">Contact number</label>
                                <input class="form-control" id="na-phone" name="new_address[phone]" maxlength="11" inputmode="numeric" value="<?= e($na['phone']) ?>" placeholder="09XXXXXXXXX" autocomplete="tel">
                                <?= $err('new_address.phone') ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="na-street">House No., street</label>
                                <input class="form-control" id="na-street" name="new_address[street]" maxlength="150" value="<?= e($na['street']) ?>" placeholder="123 Anywhere Street" autocomplete="address-line1">
                                <?= $err('new_address.street') ?>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label" for="na-brgy">Barangay</label>
                                    <input class="form-control" id="na-brgy" name="new_address[barangay]" maxlength="80" value="<?= e($na['barangay']) ?>" placeholder="Barangay Sample">
                                    <?= $err('new_address.barangay') ?>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="na-city">City / Municipality</label>
                                    <input class="form-control" id="na-city" name="new_address[city]" maxlength="80" value="<?= e($na['city']) ?>" placeholder="Anytown City" autocomplete="address-level2">
                                    <?= $err('new_address.city') ?>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="na-prov">Province</label>
                                    <input class="form-control" id="na-prov" name="new_address[province]" maxlength="80" value="<?= e($na['province']) ?>" placeholder="Sample province" autocomplete="address-level1">
                                    <?= $err('new_address.province') ?>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="na-zip">ZIP code</label>
                                    <input class="form-control" id="na-zip" name="new_address[postal_code]" maxlength="4" inputmode="numeric" value="<?= e($na['postal_code']) ?>" placeholder="1234" autocomplete="postal-code">
                                    <?= $err('new_address.postal_code') ?>
                                </div>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="na-save" name="save_address" value="1"<?= $old['save_address'] ? ' checked' : '' ?>>
                                <label class="form-check-label" for="na-save">Save it to my addresses</label>
                            </div>
                        </div>

                        <label class="form-label checkout-label mt-4" for="delivery_notes">Delivery notes (optional)</label>
                        <textarea class="form-control checkout-notes" id="delivery_notes" name="delivery_notes" maxlength="255" rows="3" placeholder="Landmark, gate code, best time to deliver"><?= e($old['delivery_notes']) ?></textarea>
                    </div>
                </section>
            </div>

            <div class="col-lg-4 d-grid gap-4 checkout-side">
                <!-- Payment method -->
                <section class="checkout-card">
                    <h2 class="checkout-title">Payment method</h2>
                    <div class="d-grid gap-3" role="radiogroup" aria-label="Payment method">
                        <label class="choice-card choice-card--sm" data-only-pickup>
                            <input type="radio" name="payment_method" value="cash_pickup" data-only-for="<?= e(PAYMENT_ONLY_FOR['cash_pickup']) ?>"<?= $old['payment_method'] === 'cash_pickup' ? ' checked' : '' ?><?= payment_method_allowed('cash_pickup', $old['fulfillment']) ? '' : ' disabled' ?>>
                            <span><b>Cash on Pickup</b><small>Pay in cash when you pick up your order. Only for pickup orders.</small></span>
                        </label>
                        <label class="choice-card choice-card--sm">
                            <input type="radio" name="payment_method" value="ewallet"<?= $old['payment_method'] === 'ewallet' ? ' checked' : '' ?>>
                            <span><b>E-Wallet GCash/Maya</b><small>Scan our QR with GCash, Maya or your bank app</small></span>
                        </label>
                    </div>
                    <?= $err('payment_method') ?>

                    <div class="qr-panel mt-3<?= $hidden('payment_method', 'ewallet') ?>" data-show-when="payment_method=ewallet">
                        <img class="qr-img" src="<?= e($paymentQr['url']) ?>" alt="MimiGuru Crafts InstaPay QR code">
                        <p class="mb-1">Send exactly <b class="qr-amount" data-cart-total><?= money($total) ?></b></p>
                        <p class="small mb-3">The QR has no amount set, so type it yourself. Then enter the reference number from your receipt.</p>
                        <label class="form-label" for="payment_ref">Reference no.</label>
                        <input class="form-control" id="payment_ref" name="payment_ref" maxlength="50" value="<?= e($old['payment_ref']) ?>" placeholder="ex. 1009 876 543210" autocomplete="off">
                        <?= $err('payment_ref') ?>
                    </div>
                </section>

                <!-- Order Summary -->
                <section class="checkout-summary">
                    <h2 class="summary-title mb-3">Order Summary</h2>
                    <p class="d-flex justify-content-between mb-1"><span>Total items:</span><span data-cart-count><?= (int) $itemCount ?></span></p>
                    <p class="d-flex justify-content-between mb-1"><span>Fulfillment</span><span data-summary="fulfillment"><?= e(FULFILLMENT_TYPES[$old['fulfillment']] ?? '') ?></span></p>
                    <p class="d-flex justify-content-between mb-3"><span>Payment</span><span data-summary="payment_method"><?= $old['payment_method'] === 'cash_pickup' ? 'Cash on Pickup' : 'E-Wallet' ?></span></p>
                    <hr>
                    <p class="d-flex justify-content-between fs-5 mb-3"><span>Total:</span><b data-cart-total><?= money($total) ?></b></p>
                    <button type="submit" class="btn btn-primary w-100 fs-5">Check Out</button>
                    <?php if ($mode === 'buy_now'): ?>
                        <p class="small text-body-secondary text-center mt-2 mb-0">Buying just this item. Your cart stays the same.</p>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </form>

    <?php if ($mode === 'cart'): ?>
        <?php foreach ($items as $item): ?>
            <?php $pid = (int) $item['product_id']; ?>
            <form id="qty-<?= $pid ?>" method="post" action="<?= url('actions/cart_update.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $pid ?>">
            </form>
            <form id="rm-<?= $pid ?>" method="post" action="<?= url('actions/cart_remove.php') ?>" data-confirm="Remove <?= e($item['name']) ?> from your cart?">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $pid ?>">
                <input type="hidden" name="back" value="checkout">
            </form>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

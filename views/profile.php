<?php
// vars: $user, $addresses, $tab (info/address/payment/password), $editing, $errors, $old
// from the "personal info", "Profile edit", "Address" and "Add/Edit Address" mockups
// no profile photos in the database yet, so everyone gets the default avatar
$fullName = trim($user['first_name'] . ' ' . $user['last_name']);
$avatar = asset('img/brand/default-avatar.png');
$tabs = [
    'info'     => 'Personal Information',
    'address'  => 'Address',
    'payment'  => 'Payment Method',
    'password' => 'Manage Password',
];
$val = fn (string $field) => e($old[$field] ?? $user[$field] ?? '');
?>
<div class="container py-4 py-lg-5">
    <div class="row g-4 align-items-start">
        <aside class="col-lg-3">
            <div class="profile-who d-flex align-items-center gap-3 mb-4">
                <img class="profile-avatar profile-avatar--sm" src="<?= $avatar ?>" alt="">
                <div class="min-w-0">
                    <p class="profile-handle text-break mb-0"><?= e($user['username']) ?></p>
                    <p class="mb-0 text-truncate"><?= e($fullName) ?></p>
                </div>
            </div>
            <nav class="profile-tabs" aria-label="Profile sections">
                <?php foreach ($tabs as $key => $label): ?>
                    <a class="profile-tab<?= $tab === $key ? ' active' : '' ?>" href="<?= url('profile' . ($key === 'info' ? '' : '?tab=' . $key)) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <form method="post" action="<?= url('logout') ?>" class="mt-4">
                    <?= csrf_field() ?>
                    <button type="submit" class="profile-tab profile-logout">Logout</button>
                </form>
            </nav>
        </aside>

        <div class="col-lg-9">
            <section class="profile-card">
                <?php if ($tab === 'info' && !$editing): ?>
                    <div class="d-flex align-items-center gap-4 mb-4 flex-wrap">
                        <img class="profile-avatar" src="<?= $avatar ?>" alt="">
                        <h1 class="profile-name mb-0 text-break"><?= e($user['username']) ?></h1>
                    </div>
                    <dl class="profile-facts">
                        <dt>First name:</dt><dd><?= e($user['first_name']) ?></dd>
                        <dt>Last name:</dt><dd><?= e($user['last_name']) ?></dd>
                        <dt>Email:</dt><dd class="text-break"><?= e($user['email']) ?></dd>
                        <dt>Contact:</dt><dd><?= e($user['contact_number']) ?></dd>
                    </dl>
                    <a class="btn btn-primary profile-btn" href="<?= url('profile?edit=1') ?>">Edit</a>

                <?php elseif ($tab === 'info'): ?>
                    <div class="d-flex align-items-center gap-4 mb-3 flex-wrap">
                        <img class="profile-avatar" src="<?= $avatar ?>" alt="">
                        <h1 class="profile-name profile-name--edit mb-0 text-break"><?= e($user['username']) ?></h1>
                    </div>
                    <form method="post" action="<?= url('profile') ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="op" value="profile">
                        <div class="row g-3 profile-form">
                            <div class="col-sm-6">
                                <label class="form-label" for="first_name">First name</label>
                                <input class="form-control<?= isset($errors['first_name']) ? ' is-invalid' : '' ?>" id="first_name" name="first_name" maxlength="50" required value="<?= $val('first_name') ?>" autocomplete="given-name">
                                <?= field_error($errors, 'first_name') ?>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="last_name">Last name</label>
                                <input class="form-control<?= isset($errors['last_name']) ? ' is-invalid' : '' ?>" id="last_name" name="last_name" maxlength="50" required value="<?= $val('last_name') ?>" autocomplete="family-name">
                                <?= field_error($errors, 'last_name') ?>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" type="email" maxlength="120" required value="<?= $val('email') ?>" autocomplete="email">
                                <?= field_error($errors, 'email') ?>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="contact_number">Contact</label>
                                <input class="form-control<?= isset($errors['contact_number']) ? ' is-invalid' : '' ?>" id="contact_number" name="contact_number" inputmode="numeric" maxlength="11" placeholder="09XXXXXXXXX" required value="<?= $val('contact_number') ?>" autocomplete="tel">
                                <?= field_error($errors, 'contact_number') ?>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mt-4">
                            <a class="me-auto small" href="<?= url('profile') ?>">Cancel</a>
                            <?php if (!is_admin($user)): ?>
                                <button type="submit" class="btn btn-danger profile-btn" form="deleteAccount">Delete</button>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary profile-btn">Save</button>
                        </div>
                    </form>
                    <form id="deleteAccount" method="post" action="<?= url('actions/account_delete.php') ?>" data-confirm="Delete your account? You'll be logged out and won't be able to log in again. Your past orders stay with the shop.">
                        <?= csrf_field() ?>
                    </form>

                <?php elseif ($tab === 'address'): ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h1 class="profile-name mb-1">Address</h1>
                            <p class="mb-0">Save, edit, and delete your delivery addresses.</p>
                        </div>
                        <button type="button" class="btn btn-primary profile-add" data-address-open>
                            <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Add Address
                        </button>
                    </div>

                    <?php if (!$addresses): ?>
                        <div class="address-card text-center py-5">
                            <p class="mb-0">No saved addresses yet. Add one so checkout is quicker next time.</p>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($addresses as $address): ?>
                        <div class="address-card">
                            <div class="min-w-0">
                                <p class="address-name mb-1">
                                    <?php if ($address['is_default']): ?><span class="address-default">Default</span><?php endif; ?>
                                    <?= e($address['recipient_name']) ?>
                                    <span class="address-label"><?= e($address['label']) ?></span>
                                </p>
                                <p class="mb-1"><?= e($address['phone']) ?></p>
                                <p class="small mb-0"><?= e(address_to_text($address)) ?></p>
                            </div>
                            <div class="address-actions">
                                <button type="button" class="btn btn-primary btn-sm" data-address-open data-address="<?= e(json_encode($address)) ?>">Edit</button>
                                <form method="post" action="<?= url('actions/address_delete.php') ?>" data-confirm="Delete this address?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $address['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm w-100">Delete</button>
                                </form>
                                <?php if (!$address['is_default']): ?>
                                    <form method="post" action="<?= url('actions/address_default.php') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $address['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-set-default w-100">Set Default</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                <?php elseif ($tab === 'payment'): ?>
                    <h1 class="profile-name mb-1">Payment Method</h1>
                    <p class="mb-4">You pay when you check out, so there's nothing to save here.</p>
                    <div class="address-card pay-card">
                        <div>
                            <p class="address-name mb-1"><i class="bi bi-qr-code me-2" aria-hidden="true"></i>E-wallet (InstaPay QR)</p>
                            <p class="small mb-2">Scan this with GCash, Maya or your bank app and type your order total. At checkout, enter the reference number from your receipt. The shop checks each payment before preparing your order. Works for pickup and delivery.</p>
                            <p class="small mb-0 text-body-secondary">Transfer fees may apply, depending on your app.</p>
                        </div>
                        <img class="pay-qr" src="<?= e(store_qr_url()) ?>" alt="MimiGuru Crafts InstaPay QR code" loading="lazy">
                    </div>
                    <div class="address-card">
                        <div>
                            <p class="address-name mb-1"><i class="bi bi-cash-coin me-2" aria-hidden="true"></i>Cash on Pickup</p>
                            <p class="small mb-0">Pay in cash when you pick up your order. Only for pickup orders.</p>
                        </div>
                    </div>

                <?php else: ?>
                    <h1 class="profile-name mb-1">Manage Password</h1>
                    <p class="mb-4">Use at least 8 characters.</p>
                    <form method="post" action="<?= url('profile?tab=password') ?>" class="profile-form" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="op" value="password">
                        <input type="text" name="username" value="<?= e($user['username']) ?>" autocomplete="username" hidden>
                        <?php foreach (['current_password' => ['Current password', 'current-password'], 'password' => ['New password', 'new-password'], 'password_confirm' => ['Confirm new password', 'new-password']] as $field => [$label, $auto]): ?>
                            <div class="mb-3">
                                <label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                                <div class="field-wrap">
                                    <input class="form-control has-eye<?= isset($errors[$field]) ? ' is-invalid' : '' ?>" id="<?= $field ?>" name="<?= $field ?>" type="password" maxlength="72" required autocomplete="<?= $auto ?>">
                                    <button type="button" class="eye" data-toggle-password aria-label="Show password"><i class="bi bi-eye-fill"></i></button>
                                </div>
                                <?= field_error($errors, $field) ?>
                            </div>
                        <?php endforeach; ?>
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary profile-btn">Change password</button>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>

<?php if ($tab === 'address'): ?>
    <!-- add/edit address pop-up. app.js fills it from the Edit button's data-address -->
    <div class="modal fade" id="addressModal" tabindex="-1" aria-labelledby="addressModalTitle">
        <div class="modal-dialog modal-dialog-centered address-dialog">
            <div class="modal-content address-pop">
                <form method="post" action="<?= url('actions/address_save.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="">
                    <input type="hidden" name="label" value="Home">
                    <h2 class="address-pop-title" id="addressModalTitle" data-add="Add Address" data-edit="Edit Address">Add Address</h2>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="a_recipient_name">Full name</label>
                            <input class="form-control" id="a_recipient_name" name="recipient_name" maxlength="100" required placeholder="Juan Dela Cruz" autocomplete="name">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="a_phone">Contact number</label>
                            <input class="form-control" id="a_phone" name="phone" inputmode="numeric" maxlength="11" pattern="09[0-9]{9}" required placeholder="09XXXXXXXXX" autocomplete="tel">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="a_street">House No., street</label>
                            <input class="form-control" id="a_street" name="street" maxlength="150" required placeholder="123 Anywhere Street" autocomplete="address-line1">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="a_barangay">Barangay</label>
                            <input class="form-control" id="a_barangay" name="barangay" maxlength="80" required placeholder="Barangay Sample">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="a_city">City / Municipality</label>
                            <input class="form-control" id="a_city" name="city" maxlength="80" required placeholder="Anytown City" autocomplete="address-level2">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="a_province">Province</label>
                            <input class="form-control" id="a_province" name="province" maxlength="80" required placeholder="Sample province" autocomplete="address-level1">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="a_postal_code">ZIP code</label>
                            <input class="form-control" id="a_postal_code" name="postal_code" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" placeholder="1234" autocomplete="postal-code">
                        </div>
                    </div>
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" id="a_is_default" name="is_default" value="1">
                        <label class="form-check-label" for="a_is_default">Set as default address</label>
                    </div>
                    <div class="d-flex justify-content-end gap-3 mt-4">
                        <button type="button" class="btn btn-danger address-pop-btn" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn address-pop-btn address-pop-save">Save address</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

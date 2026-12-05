<?php
// register card from the mockup. used by the /register page and the pop-up in layout.php
// needs: $authErrors, $authOld, $authNext, $authId (so ids don't clash), $inModal
$nextQuery = $authNext !== '' ? '?next=' . urlencode($authNext) : '';
$fid = fn (string $name) => $authId . '-' . $name;
?>
<div class="auth-pop auth-pop--register">
    <?php if ($inModal): ?>
        <button type="button" class="auth-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <?php endif; ?>
    <div class="auth-form">
        <<?= $inModal ? 'h2' : 'h1' ?> class="auth-title">REGISTER</<?= $inModal ? 'h2' : 'h1' ?>>
        <p class="auth-sub mb-4">Fill in the details below to get started.</p>

        <form method="post" action="<?= url('register') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($authNext) ?>">

            <div class="mb-3">
                <label class="form-label" for="<?= $fid('username') ?>">Username</label>
                <input class="form-control" id="<?= $fid('username') ?>" name="username" placeholder="e.g. mimi_lover" value="<?= e($authOld['username'] ?? '') ?>" autocomplete="username" required minlength="3" maxlength="30">
                <?= field_error($authErrors, 'username') ?>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label" for="<?= $fid('first_name') ?>">First name</label>
                    <input class="form-control" id="<?= $fid('first_name') ?>" name="first_name" placeholder="Juan" value="<?= e($authOld['first_name'] ?? '') ?>" autocomplete="given-name" required maxlength="50">
                    <?= field_error($authErrors, 'first_name') ?>
                </div>
                <div class="col-6">
                    <label class="form-label" for="<?= $fid('last_name') ?>">Last name</label>
                    <input class="form-control" id="<?= $fid('last_name') ?>" name="last_name" placeholder="Dela Cruz" value="<?= e($authOld['last_name'] ?? '') ?>" autocomplete="family-name" required maxlength="50">
                    <?= field_error($authErrors, 'last_name') ?>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="<?= $fid('email') ?>">Email</label>
                <input class="form-control" id="<?= $fid('email') ?>" name="email" type="email" placeholder="name@example.com" value="<?= e($authOld['email'] ?? '') ?>" autocomplete="email" required maxlength="120">
                <?= field_error($authErrors, 'email') ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="<?= $fid('contact_number') ?>">Contact number</label>
                <input class="form-control" id="<?= $fid('contact_number') ?>" name="contact_number" inputmode="numeric" placeholder="09XX XXX XXXX" value="<?= e($authOld['contact_number'] ?? '') ?>" autocomplete="tel" required maxlength="11">
                <?= field_error($authErrors, 'contact_number') ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="<?= $fid('password') ?>">Password</label>
                <div class="field-wrap">
                    <input class="form-control has-eye" id="<?= $fid('password') ?>" name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password" required minlength="8">
                    <button type="button" class="eye" data-toggle-password aria-label="Show password"><i class="bi bi-eye-fill"></i></button>
                </div>
                <?= field_error($authErrors, 'password') ?>
            </div>

            <div class="mb-4">
                <label class="form-label" for="<?= $fid('password_confirm') ?>">Confirm password</label>
                <div class="field-wrap">
                    <input class="form-control has-eye" id="<?= $fid('password_confirm') ?>" name="password_confirm" type="password" placeholder="Re-enter password" autocomplete="new-password" required>
                    <button type="button" class="eye" data-toggle-password aria-label="Show password"><i class="bi bi-eye-fill"></i></button>
                </div>
                <?= field_error($authErrors, 'password_confirm') ?>
            </div>

            <button type="submit" class="btn btn-primary w-100">Register</button>
        </form>

        <p class="text-center small mt-3 mb-0">Already have an account?
            <?php if ($inModal): ?>
                <a class="fw-bold text-decoration-none" href="#" data-bs-target="#loginModal" data-bs-toggle="modal">Sign in</a>
            <?php else: ?>
                <a class="fw-bold text-decoration-none" href="<?= url('login' . $nextQuery) ?>">Sign in</a>
            <?php endif; ?>
        </p>
    </div>
    <div class="auth-art" aria-hidden="true">
        <img src="<?= asset('img/brand/bear-wave.webp') ?>" alt="" width="586" height="869"<?= $inModal ? ' loading="lazy" decoding="async"' : '' ?>>
    </div>
</div>

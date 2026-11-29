<?php // vars: $errors, $old, $next ?>
<section class="card auth-card mx-auto my-4">
    <div class="card-body p-4">
        <h1 class="h3 mb-3">Create an account</h1>
        <form method="post" action="<?= url('register') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="<?= e($old['username'] ?? '') ?>" autocomplete="username" required minlength="3" maxlength="30">
                <?= field_error($errors, 'username') ?>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label" for="first_name">First name</label>
                    <input class="form-control" id="first_name" name="first_name" value="<?= e($old['first_name'] ?? '') ?>" autocomplete="given-name" required maxlength="50">
                    <?= field_error($errors, 'first_name') ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="last_name">Last name</label>
                    <input class="form-control" id="last_name" name="last_name" value="<?= e($old['last_name'] ?? '') ?>" autocomplete="family-name" required maxlength="50">
                    <?= field_error($errors, 'last_name') ?>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required maxlength="120">
                <?= field_error($errors, 'email') ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="contact_number">Contact number</label>
                <input class="form-control" id="contact_number" name="contact_number" inputmode="numeric" placeholder="09171234567" value="<?= e($old['contact_number'] ?? '') ?>" autocomplete="tel" required maxlength="11">
                <?= field_error($errors, 'contact_number') ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
                <?= field_error($errors, 'password') ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="password_confirm">Confirm password</label>
                <input class="form-control" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required>
                <?= field_error($errors, 'password_confirm') ?>
            </div>

            <button type="submit" class="btn btn-primary w-100">Create account</button>
        </form>
        <p class="text-body-secondary mt-3 mb-0">Already have an account? <a href="<?= url('login' . ($next !== '' ? '?next=' . urlencode($next) : '')) ?>">Log in</a></p>
    </div>
</section>

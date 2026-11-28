<?php /** Vars: $errors, $old, $next.  Form posts back to /register. Owner: front-end. */ ?>
<section class="auth-card">
    <h1>Create an account</h1>
    <form method="post" action="<?= url('register') ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <label for="username">Username</label>
        <input id="username" name="username" value="<?= e($old['username'] ?? '') ?>" autocomplete="username" required minlength="3" maxlength="30">
        <?= field_error($errors, 'username') ?>

        <div class="field-row">
            <div>
                <label for="first_name">First name</label>
                <input id="first_name" name="first_name" value="<?= e($old['first_name'] ?? '') ?>" autocomplete="given-name" required maxlength="50">
                <?= field_error($errors, 'first_name') ?>
            </div>
            <div>
                <label for="last_name">Last name</label>
                <input id="last_name" name="last_name" value="<?= e($old['last_name'] ?? '') ?>" autocomplete="family-name" required maxlength="50">
                <?= field_error($errors, 'last_name') ?>
            </div>
        </div>

        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required maxlength="120">
        <?= field_error($errors, 'email') ?>

        <label for="contact_number">Contact number</label>
        <input id="contact_number" name="contact_number" inputmode="numeric" placeholder="09171234567" value="<?= e($old['contact_number'] ?? '') ?>" autocomplete="tel" required maxlength="11">
        <?= field_error($errors, 'contact_number') ?>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
        <?= field_error($errors, 'password') ?>

        <label for="password_confirm">Confirm password</label>
        <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required>
        <?= field_error($errors, 'password_confirm') ?>

        <button type="submit" class="button">Create account</button>
    </form>
    <p class="muted">Already have an account? <a href="<?= url('login' . ($next !== '' ? '?next=' . urlencode($next) : '')) ?>">Log in</a></p>
</section>

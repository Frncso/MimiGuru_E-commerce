<?php /** Vars: $errors, $old, $next.  Form posts back to /login. Owner: front-end. */ ?>
<section class="auth-card">
    <h1>Log in</h1>
    <?php if (isset($errors['form'])): ?>
        <div class="flash flash-error" role="alert"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= url('login') ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <label for="username">Username</label>
        <input id="username" name="username" value="<?= e($old['username'] ?? '') ?>" autocomplete="username" required maxlength="30">
        <?= field_error($errors, 'username') ?>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <?= field_error($errors, 'password') ?>

        <button type="submit" class="button">Log in</button>
    </form>
    <p class="muted">New here? <a href="<?= url('register' . ($next !== '' ? '?next=' . urlencode($next) : '')) ?>">Create an account</a></p>
</section>

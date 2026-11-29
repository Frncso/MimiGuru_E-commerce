<?php // vars: $errors, $old, $next ?>
<section class="card auth-card mx-auto my-4">
    <div class="card-body p-4">
        <h1 class="h3 mb-3">Log in</h1>
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= url('login') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="<?= e($old['username'] ?? '') ?>" autocomplete="username" required maxlength="30">
                <?= field_error($errors, 'username') ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                <?= field_error($errors, 'password') ?>
            </div>

            <button type="submit" class="btn btn-primary w-100">Log in</button>
        </form>
        <p class="text-body-secondary mt-3 mb-0">New here? <a href="<?= url('register' . ($next !== '' ? '?next=' . urlencode($next) : '')) ?>">Create an account</a></p>
    </div>
</section>

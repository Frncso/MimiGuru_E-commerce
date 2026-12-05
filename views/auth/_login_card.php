<?php
// login card from the mockup. used by the /login page and the pop-up in layout.php
// needs: $authErrors, $authOld, $authNext, $authId (so ids don't clash), $inModal
$nextQuery = $authNext !== '' ? '?next=' . urlencode($authNext) : '';
?>
<div class="auth-pop auth-pop--login">
    <?php if ($inModal): ?>
        <button type="button" class="auth-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <?php endif; ?>
    <div class="auth-art" aria-hidden="true">
        <img src="<?= asset('img/brand/bear-thumbs-up.webp') ?>" alt="" width="405" height="567"<?= $inModal ? ' loading="lazy" decoding="async"' : '' ?>>
    </div>
    <div class="auth-form">
        <?php // the pop-up sits on top of another page that has its own h1 ?>
        <<?= $inModal ? 'h2' : 'h1' ?> class="auth-title">WELCOME!</<?= $inModal ? 'h2' : 'h1' ?>>
        <p class="auth-sub text-center mb-4">sign in to continue</p>

        <?php if (isset($authErrors['form'])): ?>
            <div class="alert alert-danger py-2" role="alert"><?= e($authErrors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= url('login') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($authNext) ?>">

            <div class="mb-3">
                <label class="form-label" for="<?= $authId ?>-username">Username</label>
                <div class="field-wrap has-icon">
                    <i class="bi bi-person-circle"></i>
                    <input class="form-control" id="<?= $authId ?>-username" name="username" placeholder="Enter your username" value="<?= e($authOld['username'] ?? '') ?>" autocomplete="username" required maxlength="30">
                </div>
                <?= field_error($authErrors, 'username') ?>
            </div>

            <div class="mb-4">
                <label class="form-label" for="<?= $authId ?>-password">Password</label>
                <div class="field-wrap has-icon">
                    <i class="bi bi-lock-fill"></i>
                    <input class="form-control has-eye" id="<?= $authId ?>-password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
                    <button type="button" class="eye" data-toggle-password aria-label="Show password"><i class="bi bi-eye-fill"></i></button>
                </div>
                <?= field_error($authErrors, 'password') ?>
            </div>

            <button type="submit" class="btn btn-primary w-100">Sign In</button>
        </form>

        <p class="or-line small">
            <span>Don't have an account?
                <?php if ($inModal): ?>
                    <a href="#" data-bs-target="#registerModal" data-bs-toggle="modal">Register</a>
                <?php else: ?>
                    <a href="<?= url('register' . $nextQuery) ?>">Register</a>
                <?php endif; ?>
            </span>
        </p>
    </div>
</div>

<?php // vars: $errors, $old, $next. same card as the pop-up, just on its own page ?>
<div class="container">
    <div class="auth-page">
        <?php $authErrors = $errors; $authOld = $old; $authNext = $next; $authId = 'register'; $inModal = false; require __DIR__ . '/_register_card.php'; ?>
    </div>
</div>

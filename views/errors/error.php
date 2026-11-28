<?php /** Vars: $code, $message. */ ?>
<section class="error-page">
    <p class="error-code"><?= (int) $code ?></p>
    <h1><?= e($message) ?></h1>
    <p><a class="button" href="<?= url('') ?>">Back to the shop</a></p>
</section>

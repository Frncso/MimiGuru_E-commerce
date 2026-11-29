<?php // vars: $code, $message ?>
<section class="container text-center py-5">
    <p class="error-code mb-0"><?= (int) $code ?></p>
    <h1 class="h3"><?= e($message) ?></h1>
    <p><a class="btn btn-primary" href="<?= url('') ?>">Back to the shop</a></p>
</section>

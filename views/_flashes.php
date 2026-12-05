<?php
// flash messages as little toasts in the corner (both layouts use this)
// app.js slides them in and hides the good news after a few seconds. errors stay until closed
$flashes = take_flashes();
$icons = ['success' => 'bi-check-circle-fill', 'error' => 'bi-exclamation-circle-fill', 'info' => 'bi-info-circle-fill', 'warning' => 'bi-exclamation-triangle-fill'];
?>
<div class="toast-stack" aria-live="polite" data-toast-stack>
    <?php foreach ($flashes as $flash): ?>
        <?php $type = isset($icons[$flash['type']]) ? $flash['type'] : 'info'; ?>
        <div class="mimi-toast" data-state="<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"<?= $type === 'error' ? '' : ' data-autohide' ?>>
            <i class="bi <?= $icons[$type] ?>" aria-hidden="true"></i>
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="mimi-toast-close" data-toast-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
    <?php endforeach; ?>
</div>

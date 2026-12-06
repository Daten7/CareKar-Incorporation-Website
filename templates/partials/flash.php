<?php $flashes = app()->session->flashes(); ?>
<?php if ($flashes !== []): ?>
    <div class="container flash-stack" role="status" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert--<?= e($flash['type']) ?>" data-dismissible>
                <?= icon($flash['type'] === 'error' ? 'alert' : 'check-circle') ?>
                <p><?= e($flash['message']) ?></p>
                <button type="button" class="alert__close" aria-label="Dismiss" data-dismiss><?= icon('x') ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

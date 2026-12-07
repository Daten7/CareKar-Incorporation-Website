<?php
/** @var string $token @var string|null $email */
$title = 'Unsubscribe';
$noindex = true;
$heading = 'Unsubscribe';
$eyebrow = 'Newsletter';
$intro = 'Stop car-care tips and offers by email.';
require __DIR__ . '/../partials/page-head.php';
?>
<section class="section">
    <div class="container narrow">
        <?php if ($token === ''): ?>
            <div class="card">
                <p>This unsubscribe link is not valid, or the address has already been removed from our list.</p>
                <p>Still receiving emails? Write to <a href="mailto:<?= e($site['legal']['privacy_email']) ?>"><?= e($site['legal']['privacy_email']) ?></a> and we will remove you.</p>
            </div>
        <?php else: ?>
            <form class="card form" method="post" action="/newsletter/unsubscribe">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <p>Remove <strong><?= e($email) ?></strong> from our newsletter? Your address will be deleted from the list.</p>
                <button class="btn btn--primary" type="submit">Unsubscribe</button>
            </form>
        <?php endif; ?>
    </div>
</section>

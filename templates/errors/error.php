<?php
$title = $heading;
$noindex = true;
$messages = [
    403 => 'You do not have permission to view this page. If you think this is a mistake, sign in with a different account.',
    404 => 'We could not find that page. It may have moved, or the link may be incorrect.',
    405 => 'That action is not available on this page.',
    500 => 'Something went wrong on our side. Please try again, or call us and we will sort it out.',
];
?>
<section class="error-page">
    <div class="container error-page__inner">
        <p class="error-page__code"><?= e($status) ?></p>
        <h1><?= e($heading) ?></h1>
        <p class="lead"><?= e($messages[$status] ?? '') ?></p>
        <div class="button-row">
            <a class="btn btn--primary" href="/">Back to home</a>
            <a class="btn btn--ghost" href="/book">Book a service</a>
        </div>
        <?php if (!empty($debug)): ?>
            <pre class="debug"><?= e($debug::class . ': ' . $debug->getMessage() . "\n" . $debug->getFile() . ':' . $debug->getLine() . "\n\n" . $debug->getTraceAsString()) ?></pre>
        <?php endif; ?>
    </div>
</section>

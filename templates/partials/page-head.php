<?php /** @var string $heading @var string|null $eyebrow @var string|null $intro */ ?>
<section class="page-head">
    <div class="container">
        <?php if (!empty($eyebrow)): ?><p class="eyebrow"><?= e($eyebrow) ?></p><?php endif; ?>
        <h1><?= e($heading) ?></h1>
        <?php if (!empty($intro)): ?><p class="lead"><?= e($intro) ?></p><?php endif; ?>
    </div>
</section>

<?php
/** @var list<array> $messages @var bool $unreadOnly */
$title = 'Messages';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <div class="section-head">
            <div><p class="eyebrow">Admin</p><h1>Messages</h1></div>
            <div class="segmented" role="group" aria-label="Filter messages">
                <a href="/admin/messages"<?= !$unreadOnly ? ' aria-current="page"' : '' ?>>All</a>
                <a href="/admin/messages?filter=unread"<?= $unreadOnly ? ' aria-current="page"' : '' ?>>Unread</a>
            </div>
        </div>

        <?php if ($messages === []): ?>
            <div class="empty"><?= icon('inbox') ?><p><?= $unreadOnly ? 'No unread messages.' : 'No messages yet.' ?></p></div>
        <?php else: ?>
            <div class="messages">
                <?php foreach ($messages as $m): ?>
                    <article class="card message<?= (int) $m['is_read'] ? '' : ' message--unread' ?>">
                        <header class="message__head">
                            <div>
                                <h2 class="h4"><?= e($m['subject']) ?></h2>
                                <p class="muted"><?= e($m['name']) ?> · <a href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $m['subject'])) ?>"><?= e($m['email']) ?></a><?= $m['phone'] ? ' · <a href="tel:' . e(preg_replace('/[^0-9+]/', '', (string) $m['phone'])) . '">' . e($m['phone']) . '</a>' : '' ?></p>
                            </div>
                            <time class="muted small" datetime="<?= e($m['created_at']) ?>"><?= e(fmt_datetime($m['created_at'])) ?></time>
                        </header>
                        <p class="pre-line"><?= e($m['body']) ?></p>
                        <div class="button-row">
                            <form method="post" action="/admin/messages/<?= e($m['id']) ?>/read">
                                <?= csrf_field() ?>
                                <input type="hidden" name="read" value="<?= (int) $m['is_read'] ? '0' : '1' ?>">
                                <button class="btn btn--ghost btn--sm" type="submit"><?= (int) $m['is_read'] ? 'Mark unread' : 'Mark as read' ?></button>
                            </form>
                            <form method="post" action="/admin/messages/<?= e($m['id']) ?>/delete" data-confirm="Delete this message permanently?">
                                <?= csrf_field() ?>
                                <button class="btn btn--ghost-danger btn--sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

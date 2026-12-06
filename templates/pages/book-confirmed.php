<?php
/** @var array $booking @var string $serviceName */
$title = 'Booking received';
$noindex = true;
?>
<section class="section">
    <div class="container narrow">
        <div class="card confirm">
            <span class="confirm__icon"><?= icon('check-circle') ?></span>
            <h1>Thanks, <?= e(strtok((string) $booking['name'], ' ')) ?>! Your booking is in.</h1>
            <p class="lead">We’ve emailed the details to <strong><?= e($booking['email']) ?></strong>. We’ll confirm your slot shortly.</p>

            <p class="confirm__ref">Booking reference <strong><?= e($booking['reference']) ?></strong></p>

            <dl class="summary">
                <div><dt>Service</dt><dd><?= e($serviceName) ?></dd></div>
                <div><dt>When</dt><dd><?= e(fmt_date($booking['booking_date'])) ?> at <?= e($booking['booking_time']) ?></dd></div>
                <div><dt>Car</dt><dd><?= e(trim($booking['vehicle_year'] . ' ' . $booking['vehicle_make'] . ' ' . $booking['vehicle_model'])) ?> · <?= e($booking['plate']) ?></dd></div>
                <div><dt>Status</dt><dd><?= status_badge((string) $booking['status']) ?></dd></div>
            </dl>

            <div class="button-row center">
                <?php if (current_user()): ?>
                    <a class="btn btn--primary" href="/account">Go to my garage</a>
                <?php else: ?>
                    <a class="btn btn--primary" href="/register">Create an account to track it</a>
                <?php endif; ?>
                <a class="btn btn--ghost" href="/">Back to home</a>
            </div>
            <p class="hint center">Need to change something? Call <a href="tel:<?= e($site['business']['phone_href']) ?>"><?= e($site['business']['phone']) ?></a> and quote your reference.</p>
        </div>
    </div>
</section>

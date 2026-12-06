<?php
/**
 * @var array $user @var array|null $openEntry @var int $todayMinutes @var int $weekMinutes
 * @var list<array> $jobs @var list<array> $tomorrow @var CareKar\Services\BookingService $booking
 */
$title = 'Job board';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Staff portal · <?= e(now()->format('l j F')) ?></p>
                <h1>Job board</h1>
            </div>
        </div>

        <div class="clock-card card<?= $openEntry ? ' is-in' : '' ?>">
            <div class="clock-card__status">
                <span class="clock-card__dot" aria-hidden="true"></span>
                <div>
                    <strong><?= $openEntry ? 'Clocked in since ' . e(fmt_date($openEntry['clock_in'], 'H:i')) : 'Not clocked in' ?></strong>
                    <span class="muted">Today <?= e(fmt_minutes($todayMinutes)) ?> · This week <?= e(fmt_minutes($weekMinutes)) ?></span>
                </div>
            </div>
            <form method="post" action="/staff/clock">
                <?= csrf_field() ?>
                <button class="btn btn--lg <?= $openEntry ? 'btn--dark' : 'btn--primary' ?>" type="submit"><?= icon('clock') ?> <?= $openEntry ? 'Clock out' : 'Clock in' ?></button>
            </form>
        </div>

        <h2 class="h3 section-head--spaced">Today’s jobs (<?= count($jobs) ?>)</h2>
        <?php if ($jobs === []): ?>
            <div class="empty"><?= icon('clipboard') ?><p>No bookings today.</p></div>
        <?php else: ?>
            <div class="jobs">
                <?php foreach ($jobs as $j): ?>
                    <article class="card job job--<?= e($j['status']) ?>">
                        <div class="job__head">
                            <span class="job__time"><?= e($j['booking_time']) ?></span>
                            <div>
                                <h3><?= e($booking->serviceName((string) $j['service'])) ?></h3>
                                <p><?= e(trim($j['vehicle_year'] . ' ' . $j['vehicle_make'] . ' ' . $j['vehicle_model'])) ?> · <span class="plate plate--sm"><?= e($j['plate']) ?></span></p>
                            </div>
                            <?= status_badge((string) $j['status']) ?>
                        </div>
                        <dl class="job__meta">
                            <div><dt>Customer</dt><dd><?= e($j['name']) ?> · <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $j['phone'])) ?>"><?= e($j['phone']) ?></a></dd></div>
                            <div><dt>Ref</dt><dd class="mono"><?= e($j['reference']) ?></dd></div>
                            <div><dt>Technician</dt><dd><?= e($j['technician_name'] ?? 'Unassigned') ?></dd></div>
                            <?php if ($j['notes']): ?><div class="job__notes"><dt>Customer notes</dt><dd><?= e($j['notes']) ?></dd></div><?php endif; ?>
                        </dl>
                        <?php if (in_array($j['status'], ['pending', 'confirmed', 'in_progress'], true)): ?>
                            <form method="post" action="/staff/jobs/<?= e($j['id']) ?>" class="job__form">
                                <?= csrf_field() ?>
                                <div class="field-row">
                                    <div class="field">
                                        <label for="notes-<?= e($j['id']) ?>">Work notes</label>
                                        <textarea id="notes-<?= e($j['id']) ?>" name="work_notes" rows="2" maxlength="2000" placeholder="Parts fitted, findings, advice for next service"><?= e($j['work_notes'] ?? '') ?></textarea>
                                    </div>
                                    <div class="field field--narrow">
                                        <label for="km-<?= e($j['id']) ?>">Odometer (km)</label>
                                        <input id="km-<?= e($j['id']) ?>" name="mileage" type="number" inputmode="numeric" min="0" max="2000000" value="<?= e($j['mileage'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="button-row">
                                    <?php if ($j['status'] !== 'in_progress'): ?>
                                        <button class="btn btn--ghost btn--sm" name="action" value="start" type="submit">Start job</button>
                                    <?php endif; ?>
                                    <button class="btn btn--primary btn--sm" name="action" value="complete" type="submit" data-confirm="Mark <?= e($j['reference']) ?> complete and email the customer?"><?= icon('check') ?> Complete &amp; notify</button>
                                </div>
                            </form>
                        <?php elseif ($j['work_notes']): ?>
                            <p class="job__done"><?= icon('check-circle') ?> <?= e($j['work_notes']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="h3 section-head--spaced">Tomorrow (<?= count($tomorrow) ?>)</h2>
        <?php if ($tomorrow === []): ?>
            <p class="muted">Nothing booked yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Time</th><th scope="col">Service</th><th scope="col">Car</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($tomorrow as $j): ?>
                        <tr><td><?= e($j['booking_time']) ?></td><td><?= e($booking->serviceName((string) $j['service'])) ?></td><td><?= e($j['vehicle_make'] . ' ' . $j['vehicle_model']) ?> <span class="muted"><?= e($j['plate']) ?></span></td><td><?= status_badge((string) $j['status']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

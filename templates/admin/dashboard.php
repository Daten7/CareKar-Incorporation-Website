<?php
/**
 * @var array<string,int> $counts @var int $todayCount @var list<array> $today @var list<array> $upcoming
 * @var int $unread @var int $customers @var int $subscribers @var list<array> $clockedIn @var array<string,int> $popular
 * @var CareKar\Services\BookingService $booking
 * @var array{open: int, overdue: int, due_soon: int} $privacyCounts @var int $complianceIssues
 */
$title = 'Admin overview';
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
$maxPopular = max([1, ...array_values($popular)]);
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Admin · <?= e(now()->format('l j F Y')) ?></p>
                <h1>Workshop overview</h1>
            </div>
            <a class="btn btn--ghost" href="/admin/bookings/export"><?= icon('download') ?> Export bookings</a>
        </div>

        <?php if ($privacyCounts['overdue'] > 0 || $privacyCounts['due_soon'] > 0 || $complianceIssues > 0): ?>
            <div class="alert alert--info" role="status">
                <?= icon('shield') ?>
                <p>
                    <?php if ($privacyCounts['overdue'] > 0): ?><?= e($privacyCounts['overdue']) ?> privacy request(s) are past their legal deadline. <?php endif; ?>
                    <?php if ($privacyCounts['due_soon'] > 0): ?><?= e($privacyCounts['due_soon']) ?> privacy request(s) are due within 7 days. <?php endif; ?>
                    <?php if ($complianceIssues > 0): ?><?= e($complianceIssues) ?> compliance item(s) need attention. <?php endif; ?>
                    <a href="/admin/privacy">Open Privacy</a>
                </p>
            </div>
        <?php endif; ?>

        <div class="kpis">
            <a class="kpi" href="/admin/bookings?from=<?= e(now()->format('Y-m-d')) ?>&amp;to=<?= e(now()->format('Y-m-d')) ?>"><span>Today’s bookings</span><strong><?= e($todayCount) ?></strong></a>
            <a class="kpi kpi--warn" href="/admin/bookings?status=pending"><span>Awaiting confirmation</span><strong><?= e($counts['pending']) ?></strong></a>
            <a class="kpi" href="/admin/bookings?status=in_progress"><span>In the workshop</span><strong><?= e($counts['in_progress']) ?></strong></a>
            <a class="kpi<?= $unread ? ' kpi--warn' : '' ?>" href="/admin/messages?filter=unread"><span>Unread messages</span><strong><?= e($unread) ?></strong></a>
            <a class="kpi" href="/admin/customers"><span>Customer accounts</span><strong><?= e($customers) ?></strong></a>
            <a class="kpi" href="/admin/subscribers/export" title="Download subscriber list (CSV)"><span>Newsletter subscribers</span><strong><?= e($subscribers) ?></strong></a>
        </div>

        <div class="admin-grid">
            <div>
                <h2 class="h3">Today</h2>
                <?php if ($today === []): ?>
                    <div class="empty"><?= icon('calendar') ?><p>No bookings today.</p></div>
                <?php else: ?>
                    <?php $rows = $today; require __DIR__ . '/_booking-table.php'; ?>
                <?php endif; ?>

                <h2 class="h3 section-head--spaced">Next 7 days</h2>
                <?php if ($upcoming === []): ?>
                    <p class="muted">No upcoming bookings.</p>
                <?php else: ?>
                    <?php $rows = $upcoming; require __DIR__ . '/_booking-table.php'; ?>
                <?php endif; ?>
            </div>

            <aside>
                <div class="card">
                    <h2 class="h4">On the clock</h2>
                    <?php if ($clockedIn === []): ?>
                        <p class="muted">Nobody is clocked in.</p>
                    <?php else: ?>
                        <ul class="simple-list">
                            <?php foreach ($clockedIn as $e): ?>
                                <li><span class="dot dot--green" aria-hidden="true"></span> <?= e($e['name']) ?> <span class="muted">since <?= e(fmt_date($e['clock_in'], 'H:i')) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <a class="link-arrow" href="/admin/timesheets">Timesheets <?= icon('arrow-right') ?></a>
                </div>
                <div class="card">
                    <h2 class="h4">Popular this month</h2>
                    <?php if ($popular === []): ?>
                        <p class="muted">No bookings yet this month.</p>
                    <?php else: ?>
                        <ul class="bars">
                            <?php foreach ($popular as $slug => $count): ?>
                                <li>
                                    <span class="bars__label"><?= e($booking->serviceName((string) $slug)) ?></span>
                                    <meter min="0" max="<?= e($maxPopular) ?>" value="<?= e($count) ?>"><?= e($count) ?></meter>
                                    <span class="bars__value"><?= e($count) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <div class="card">
                    <h2 class="h4">All-time by status</h2>
                    <ul class="simple-list">
                        <?php foreach ($counts as $status => $n): ?>
                            <li><a href="/admin/bookings?status=<?= e($status) ?>"><?= status_badge($status) ?></a> <strong><?= e($n) ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</section>

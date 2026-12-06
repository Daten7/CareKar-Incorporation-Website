<?php
/** @var array $b @var list<array> $technicians @var list<string> $times @var CareKar\Services\BookingService $booking */
$title = 'Booking ' . $b['reference'];
$noindex = true;
require __DIR__ . '/../partials/portal-nav.php';
?>
<section class="section section--tight">
    <div class="container">
        <p><a class="link-arrow link-arrow--back" href="/admin/bookings">&larr; All bookings</a></p>
        <div class="section-head">
            <div>
                <p class="eyebrow mono"><?= e($b['reference']) ?></p>
                <h1><?= e($booking->serviceName((string) $b['service'])) ?></h1>
            </div>
            <?= status_badge((string) $b['status']) ?>
        </div>

        <div class="admin-grid">
            <form class="card form" method="post" action="/admin/bookings/<?= e($b['id']) ?>" novalidate>
                <?= csrf_field() ?>
                <h2 class="h4">Manage booking</h2>
                <div class="field-row">
                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status"<?= invalid_attr('status') ?>>
                            <?php foreach (CareKar\Repositories\BookingRepository::STATUSES as $s): ?>
                                <option value="<?= e($s) ?>" <?= old('status', $b['status']) === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('status') ?>
                    </div>
                    <div class="field">
                        <label for="technician_id">Technician</label>
                        <select id="technician_id" name="technician_id"<?= invalid_attr('technician_id') ?>>
                            <option value="">Unassigned</option>
                            <?php foreach ($technicians as $t): ?>
                                <option value="<?= e($t['id']) ?>" <?= old('technician_id', (string) $b['technician_id']) === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('technician_id') ?>
                    </div>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="booking_date">Date</label>
                        <input id="booking_date" name="booking_date" type="date" value="<?= e(old('booking_date', $b['booking_date'])) ?>" required<?= invalid_attr('booking_date') ?>>
                        <?= field_error('booking_date') ?>
                    </div>
                    <div class="field">
                        <label for="booking_time">Time</label>
                        <select id="booking_time" name="booking_time"<?= invalid_attr('booking_time') ?>>
                            <?php foreach (array_unique([...$times, (string) $b['booking_time']]) as $t): ?>
                                <option <?= old('booking_time', $b['booking_time']) === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('booking_time') ?>
                    </div>
                </div>
                <div class="field">
                    <label for="work_notes">Work notes <span class="optional">(visible to the customer in their history)</span></label>
                    <textarea id="work_notes" name="work_notes" rows="4" maxlength="2000"<?= invalid_attr('work_notes') ?>><?= e(old('work_notes', $b['work_notes'] ?? '')) ?></textarea>
                    <?= field_error('work_notes') ?>
                </div>
                <label class="checkbox"><input type="checkbox" name="notify" value="1" checked> Email the customer if the status, date or time changes</label>
                <button class="btn btn--primary" type="submit">Save changes</button>
            </form>

            <aside>
                <div class="card">
                    <h2 class="h4">Customer</h2>
                    <dl class="summary summary--stack">
                        <div><dt>Name</dt><dd><?= e($b['name']) ?><?= $b['user_id'] ? ' <span class="badge">Account</span>' : '' ?></dd></div>
                        <div><dt>Phone</dt><dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $b['phone'])) ?>"><?= e($b['phone']) ?></a></dd></div>
                        <div><dt>Email</dt><dd><a href="mailto:<?= e($b['email']) ?>"><?= e($b['email']) ?></a></dd></div>
                    </dl>
                </div>
                <div class="card">
                    <h2 class="h4">Vehicle</h2>
                    <dl class="summary summary--stack">
                        <div><dt>Car</dt><dd><?= e(trim($b['vehicle_year'] . ' ' . $b['vehicle_make'] . ' ' . $b['vehicle_model'])) ?></dd></div>
                        <div><dt>Plate</dt><dd><span class="plate plate--sm"><?= e($b['plate']) ?></span></dd></div>
                        <div><dt>Mileage</dt><dd><?= e(km($b['mileage'])) ?></dd></div>
                    </dl>
                </div>
                <?php if ($b['notes']): ?>
                    <div class="card"><h2 class="h4">Customer notes</h2><p class="pre-line"><?= e($b['notes']) ?></p></div>
                <?php endif; ?>
                <p class="muted small">Created <?= e(fmt_datetime($b['created_at'])) ?> · Updated <?= e(fmt_datetime($b['updated_at'])) ?></p>
            </aside>
        </div>
    </div>
</section>

<?php /** @var list<array> $rows @var CareKar\Services\BookingService $booking */ ?>
<div class="table-wrap">
    <table class="table table--hover">
        <thead>
        <tr><th scope="col">Ref</th><th scope="col">When</th><th scope="col">Service</th><th scope="col">Customer</th><th scope="col">Car</th><th scope="col">Technician</th><th scope="col">Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $b): ?>
            <tr>
                <td class="nowrap"><a class="mono" href="/admin/bookings/<?= e($b['id']) ?>"><?= e($b['reference']) ?></a></td>
                <td class="nowrap"><?= e(fmt_date($b['booking_date'], 'D j M')) ?><br><span class="muted"><?= e($b['booking_time']) ?></span></td>
                <td><?= e($booking->serviceName((string) $b['service'])) ?></td>
                <td><?= e($b['name']) ?><br><span class="muted nowrap"><?= e($b['phone']) ?></span></td>
                <td><?= e($b['vehicle_make'] . ' ' . $b['vehicle_model']) ?><br><span class="muted nowrap"><?= e($b['plate']) ?></span></td>
                <td><?= e($b['technician_name'] ?? '-') ?></td>
                <td><?= status_badge((string) $b['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

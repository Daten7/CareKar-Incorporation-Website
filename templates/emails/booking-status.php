<?php
/** @var array $booking @var string $serviceName @var array $site */
$lines = [
    'confirmed' => 'Good news: your booking is confirmed. We look forward to seeing you.',
    'in_progress' => 'Your car is now in the workshop. We will let you know as soon as it is ready.',
    'completed' => 'Your car is ready for collection.',
    'cancelled' => 'Your booking has been cancelled. If this is unexpected, please get in touch and we will rebook you.',
];
?>
Hi <?= strtok((string) $booking['name'], ' ') ?>,

<?= $lines[$booking['status']] ?? 'There is an update to your booking.' ?>


Reference:  <?= $booking['reference'] ?>

Service:    <?= $serviceName ?>

Date:       <?= fmt_date($booking['booking_date']) ?> at <?= $booking['booking_time'] ?>

Car:        <?= trim($booking['vehicle_make'] . ' ' . $booking['vehicle_model']) ?> (<?= $booking['plate'] ?>)
<?php if (!empty($booking['work_notes']) && $booking['status'] === 'completed'): ?>

Work carried out:
<?= $booking['work_notes'] ?>

<?php endif; ?>

Questions? Call <?= $site['business']['phone'] ?> or reply to this email.

The <?= $site['business']['short_name'] ?> team

<?php /** @var array $booking @var string $serviceName @var string $url */ ?>
Booking <?= $booking['reference'] ?> (<?= status_label((string) $booking['status']) ?>)

Service:   <?= $serviceName ?>

When:      <?= fmt_date($booking['booking_date']) ?> at <?= $booking['booking_time'] ?>

Customer:  <?= $booking['name'] ?> · <?= $booking['phone'] ?> · <?= $booking['email'] ?>

Car:       <?= trim($booking['vehicle_year'] . ' ' . $booking['vehicle_make'] . ' ' . $booking['vehicle_model']) ?> (<?= $booking['plate'] ?>)<?= $booking['mileage'] ? ', ' . number_format((int) $booking['mileage']) . ' km' : '' ?>

Notes:     <?= $booking['notes'] ?: '(none)' ?>


Manage it: <?= $url ?>

<?php

declare(strict_types=1);

namespace CareKar\Services;

use DateTimeImmutable;

/**
 * Works out which maintenance items are due, from the odometer reading and
 * (optionally) the date of the last service.
 */
final class MaintenancePlanner
{
    /** Items within this many km of their next interval are flagged "due soon". */
    public const SOON_KM = 1500;

    /** @param list<array{item: string, km: int, months: int, service: string}> $schedule */
    public function __construct(private array $schedule)
    {
    }

    /**
     * @return list<array{item: string, service: string, interval_km: int, interval_months: int, next_km: int, km_left: int, status: string}>
     *         status is 'due' (at/over interval or overdue by time), 'soon' or 'ok'. Sorted most urgent first.
     */
    public function plan(int $mileage, ?string $lastServiceDate = null): array
    {
        $mileage = max(0, $mileage);
        $monthsSince = null;
        if ($lastServiceDate) {
            $last = DateTimeImmutable::createFromFormat('!Y-m-d', $lastServiceDate);
            if ($last !== false) {
                $diff = $last->diff(now());
                $monthsSince = $diff->invert ? 0 : $diff->y * 12 + $diff->m;
            }
        }

        $rows = [];
        foreach ($this->schedule as $entry) {
            $interval = max(1, (int) $entry['km']);
            $nextKm = (intdiv($mileage, $interval) + 1) * $interval;
            $kmLeft = $nextKm - $mileage;
            // Just passed a multiple (within 5% of the interval) counts as due now.
            $justPassed = $mileage >= $interval && ($mileage % $interval) <= (int) round($interval * 0.05);

            $status = 'ok';
            if ($justPassed || ($monthsSince !== null && $monthsSince >= (int) $entry['months'])) {
                $status = 'due';
            } elseif ($kmLeft <= self::SOON_KM) {
                $status = 'soon';
            }

            $rows[] = [
                'item' => $entry['item'],
                'service' => $entry['service'],
                'interval_km' => $interval,
                'interval_months' => (int) $entry['months'],
                'next_km' => $justPassed ? $mileage - ($mileage % $interval) : $nextKm,
                'km_left' => $justPassed ? 0 : $kmLeft,
                'status' => $status,
            ];
        }

        $rank = ['due' => 0, 'soon' => 1, 'ok' => 2];
        usort($rows, static fn (array $a, array $b): int => [$rank[$a['status']], $a['km_left']] <=> [$rank[$b['status']], $b['km_left']]);

        return $rows;
    }

    /** @param list<array<string, mixed>> $plan @return int number of items due or due soon */
    public static function attentionCount(array $plan): int
    {
        return count(array_filter($plan, static fn (array $r): bool => $r['status'] !== 'ok'));
    }
}

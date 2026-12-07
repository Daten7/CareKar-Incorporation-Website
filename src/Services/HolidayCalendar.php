<?php

declare(strict_types=1);

namespace CareKar\Services;

use CareKar\Repositories\CalendarRepository;
use DateTimeImmutable;

/**
 * Which days the workshop is closed for public holidays and one-off closures.
 *
 * Statutory holidays are calculated from config/site.php → holidays (Public Holidays Act, 2001
 * (Act 601) as amended in 2025):
 *  - fixed dates (New Year's Day, Independence Day, Christmas…)
 *  - Easter-based days (Good Friday, Easter Monday), calculated for any year
 *  - Farmers' Day, the first Friday of December
 *  - a fixed holiday that falls on a Saturday or Sunday is also observed on the next working
 *    Monday (or the next free weekday if that Monday is already a holiday)
 *
 * Staff add what can't be calculated in Admin → Calendar (calendar_overrides table):
 *  - closed days: Eid al-Fitr and Eid al-Adha (moon sighting), holidays the Government declares
 *    or moves, staff training…
 *  - open days: a statutory date the Government moved to another day, so the workshop opens
 */
final class HolidayCalendar
{
    /** @var array<int, array<string, string>> year => [Y-m-d => name] */
    private array $cache = [];

    /** @param array<string, mixed> $config config/site.php → holidays */
    public function __construct(private array $config, private ?CalendarRepository $overrides = null)
    {
    }

    /**
     * Statutory public holidays for a year, including substitute Mondays.
     *
     * @return array<string, string> Y-m-d => holiday name, sorted by date
     */
    public function statutory(int $year): array
    {
        if (isset($this->cache[$year])) {
            return $this->cache[$year];
        }

        $days = [];
        $fixed = [];
        foreach ((array) ($this->config['fixed'] ?? []) as $md => $name) {
            $date = sprintf('%04d-%s', $year, $md);
            if (checkdate((int) substr($md, 0, 2), (int) substr($md, 3, 2), $year)) {
                $days[$date] = (string) $name;
                $fixed[$date] = (string) $name;
            }
        }

        $easter = self::easterSunday($year);
        foreach ((array) ($this->config['easter'] ?? []) as $name => $offset) {
            $days[$easter->modify(sprintf('%+d days', (int) $offset))->format('Y-m-d')] = (string) $name;
        }

        if (!empty($this->config['first_friday_of_december'])) {
            $days[(new DateTimeImmutable("first friday of december {$year}"))->format('Y-m-d')] = (string) $this->config['first_friday_of_december'];
        }

        if (!empty($this->config['weekend_to_monday'])) {
            ksort($fixed);
            foreach ($fixed as $date => $name) {
                $day = new DateTimeImmutable($date);
                if ((int) $day->format('N') < 6) {
                    continue;
                }
                $observed = $day->modify('next monday');
                while (isset($days[$observed->format('Y-m-d')]) || (int) $observed->format('N') >= 6) {
                    $observed = $observed->modify('+1 day');
                }
                $days[$observed->format('Y-m-d')] = $name . ' (observed)';
            }
        }

        ksort($days);

        return $this->cache[$year] = $days;
    }

    /**
     * Why the workshop is closed on this date for a holiday or closure, or null if it isn't.
     * (Regular weekly closing days, e.g. Sundays, are handled by the opening hours.)
     */
    public function closedReason(DateTimeImmutable $day): ?string
    {
        $date = $day->format('Y-m-d');
        $override = $this->overrides?->forDay($date);
        if ($override !== null) {
            return (int) $override['is_open'] === 1 ? null : (string) $override['reason'];
        }

        return $this->statutory((int) $day->format('Y'))[$date] ?? null;
    }

    /**
     * Every holiday or closure between two dates (inclusive), for the booking page and admin.
     *
     * @return list<array{date: string, name: string, source: string, closed: bool, id: ?int}>
     *         source: 'statutory' | 'override'; closed is false for "open anyway" overrides
     */
    public function between(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $items = [];
        for ($year = (int) $from->format('Y'); $year <= (int) $to->format('Y'); $year++) {
            foreach ($this->statutory($year) as $date => $name) {
                if ($date >= $from->format('Y-m-d') && $date <= $to->format('Y-m-d')) {
                    $items[$date] = ['date' => $date, 'name' => $name, 'source' => 'statutory', 'closed' => true, 'id' => null];
                }
            }
        }
        foreach ($this->overrides?->between($from->format('Y-m-d'), $to->format('Y-m-d')) ?? [] as $row) {
            $isOpen = (int) $row['is_open'] === 1;
            $statutoryName = $items[$row['day']]['name'] ?? null;
            $items[$row['day']] = [
                'date' => (string) $row['day'],
                'name' => $isOpen && $statutoryName !== null ? "{$statutoryName}: open ({$row['reason']})" : (string) $row['reason'],
                'source' => 'override',
                'closed' => !$isOpen,
                'id' => (int) $row['id'],
            ];
        }
        ksort($items);

        return array_values($items);
    }

    /** Easter Sunday (Gregorian calendar), using the Meeus/Jones/Butcher algorithm. */
    public static function easterSunday(int $year): DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
    }
}

<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Services\HolidayCalendar;
use CareKar\Tests\TestCase;
use DateTimeImmutable;

final class HolidayCalendarTest extends TestCase
{
    public function testEasterIsCalculatedCorrectly(): void
    {
        $known = ['2024' => '2024-03-31', '2025' => '2025-04-20', '2026' => '2026-04-05', '2027' => '2027-03-28', '2038' => '2038-04-25'];
        foreach ($known as $year => $date) {
            self::assertSame($date, HolidayCalendar::easterSunday((int) $year)->format('Y-m-d'), "Easter {$year}");
        }
    }

    public function testStatutoryHolidaysFor2027(): void
    {
        $days = $this->app->holidays()->statutory(2027);

        self::assertSame("New Year's Day", $days['2027-01-01']);
        self::assertSame('Constitution Day', $days['2027-01-07']);
        self::assertSame('Good Friday', $days['2027-03-26']);
        self::assertSame('Easter Monday', $days['2027-03-29']);
        self::assertSame('Republic Day', $days['2027-07-01']);
        self::assertSame('Founders’ Day (Kwame Nkrumah Memorial Day)', $days['2027-09-21']);
        self::assertSame('Farmers’ Day', $days['2027-12-03']); // first Friday of December
        // Commemorative days are not days off.
        self::assertArrayNotHasKey('2027-08-04', $days);
        self::assertArrayNotHasKey('2027-05-25', $days);
    }

    public function testWeekendHolidaysAreObservedOnTheNextFreeWeekday(): void
    {
        $days = $this->app->holidays()->statutory(2027);

        // Independence Day on Saturday 6 March 2027 → Monday 8 March.
        self::assertSame('Independence Day (observed)', $days['2027-03-08']);
        // Christmas (Sat) and Boxing Day (Sun) 2027 → Monday 27 and Tuesday 28 December.
        self::assertSame('Christmas Day (observed)', $days['2027-12-27']);
        self::assertSame('Boxing Day (observed)', $days['2027-12-28']);
        // Boxing Day on Saturday 26 December 2026 → Monday 28 December 2026.
        self::assertSame('Boxing Day (observed)', $this->app->holidays()->statutory(2026)['2026-12-28']);
    }

    public function testStaffOverridesCloseExtraDaysAndReopenMovedHolidays(): void
    {
        $calendar = $this->app->holidays();
        $this->app->calendarOverrides()->set('2026-06-12', false, 'Eid al-Adha', null);
        $this->app->calendarOverrides()->set('2026-07-01', true, 'holiday moved to Friday', null);

        self::assertSame('Eid al-Adha', $calendar->closedReason(new DateTimeImmutable('2026-06-12')));
        self::assertNull($calendar->closedReason(new DateTimeImmutable('2026-07-01')));
        self::assertNotSame([], $this->app->booking()->slotTimes(new DateTimeImmutable('2026-07-01')));
        self::assertSame([], $this->app->booking()->slotTimes(new DateTimeImmutable('2026-06-12')));

        $listed = $calendar->between(new DateTimeImmutable('2026-06-01'), new DateTimeImmutable('2026-07-31'));
        self::assertSame(['2026-06-12', '2026-07-01'], array_column($listed, 'date'));
        self::assertFalse($listed[1]['closed']);
    }

    public function testExpectedEidDatesAreSeededByTheMigration(): void
    {
        self::assertNotNull($this->app->calendarOverrides()->forDay('2027-03-10'));
        self::assertNotNull($this->app->calendarOverrides()->forDay('2027-05-17'));
    }
}

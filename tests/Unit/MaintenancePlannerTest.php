<?php

declare(strict_types=1);

namespace CareKar\Tests\Unit;

use CareKar\Tests\TestCase;

final class MaintenancePlannerTest extends TestCase
{
    /** @return array<string, array<string, mixed>> */
    private function byItem(array $plan): array
    {
        return array_column($plan, null, 'item');
    }

    public function testJustPassedIntervalIsDue(): void
    {
        $plan = $this->byItem($this->app->planner()->plan(30100));

        self::assertSame('due', $plan['Engine oil & filter']['status']); // 30,000 = 4 × 7,500
        self::assertSame(0, $plan['Engine oil & filter']['km_left']);
    }

    public function testApproachingIntervalIsDueSoon(): void
    {
        $plan = $this->byItem($this->app->planner()->plan(39000));

        self::assertSame('soon', $plan['Brake fluid replacement']['status']); // 40,000 km interval
        self::assertSame(1000, $plan['Brake fluid replacement']['km_left']);
    }

    public function testOverdueByTimeIsDue(): void
    {
        $plan = $this->byItem($this->app->planner()->plan(3000, '2025-01-01'));

        self::assertSame('due', $plan['Battery health test']['status']); // 12-month interval, 17 months ago
    }

    public function testResultsAreSortedMostUrgentFirst(): void
    {
        $plan = $this->app->planner()->plan(30100);
        $rank = ['due' => 0, 'soon' => 1, 'ok' => 2];
        $ranks = array_map(static fn ($r) => $rank[$r['status']], $plan);

        $sorted = $ranks;
        sort($sorted);

        self::assertSame($sorted, $ranks);
    }
}

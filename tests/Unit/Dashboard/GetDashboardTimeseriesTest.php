<?php

namespace Tests\Unit\Dashboard;

use App\Actions\Dashboard\GetDashboardTimeseries;
use App\Enums\TimeseriesGranularity;
use App\Support\DataVersion;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class GetDashboardTimeseriesTest extends TestCase
{
    private const TOTALS = [
        '2026-12-01' => ['orders_count' => 2, 'revenue_total' => 3000],
        '2026-12-03' => ['orders_count' => 1, 'revenue_total' => 1000],
    ];

    public function test_ut_14_day_series_fills_missing_days_with_zero(): void
    {
        $this->assertSame([
            ['period_start' => '2026-12-01', 'orders_count' => 2, 'revenue_total' => 3000],
            ['period_start' => '2026-12-02', 'orders_count' => 0, 'revenue_total' => 0],
            ['period_start' => '2026-12-03', 'orders_count' => 1, 'revenue_total' => 1000],
        ], $this->fill(TimeseriesGranularity::Day, self::TOTALS));
    }

    public function test_ut_14_week_series_starts_on_the_monday_of_the_first_week(): void
    {
        $this->assertSame([
            ['period_start' => '2026-11-30', 'orders_count' => 3, 'revenue_total' => 4000],
        ], $this->fill(TimeseriesGranularity::Week, [
            '2026-11-30' => ['orders_count' => 3, 'revenue_total' => 4000],
        ]));
    }

    public function test_ut_14_month_series_starts_on_the_first_day_of_the_month(): void
    {
        $this->assertSame([
            ['period_start' => '2026-12-01', 'orders_count' => 0, 'revenue_total' => 0],
        ], $this->fill(TimeseriesGranularity::Month, []));
    }

    /**
     * @param  array<string, array{orders_count: int, revenue_total: int}>  $totals
     * @return list<array{period_start: string, orders_count: int, revenue_total: int}>
     */
    private function fill(TimeseriesGranularity $granularity, array $totals): array
    {
        return (new GetDashboardTimeseries(new DataVersion))->fillPeriods(
            $granularity,
            CarbonImmutable::parse('2026-12-01', 'UTC'),
            CarbonImmutable::parse('2026-12-03', 'UTC'),
            $totals,
        );
    }
}

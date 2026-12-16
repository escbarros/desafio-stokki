<?php

namespace Tests\Feature\Dashboard;

use App\Models\Order;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTimeseriesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const DECEMBER_QUERY = 'from=2026-12-01&to=2026-12-31';

    protected function setUp(): void
    {
        parent::setUp();

        $orders = [
            ['2026-11-30 12:00:00', 99999],
            ['2026-12-01 09:00:00', 1000],
            ['2026-12-01 18:00:00', 2000],
            ['2026-12-03 10:00:00', 3000],
            ['2026-12-08 10:00:00', 4000],
            ['2026-12-31 23:59:59', 5000],
            ['2027-01-01 00:00:00', 88888],
        ];

        foreach ($orders as [$createdAt, $total]) {
            Order::factory()->create(['created_at' => $createdAt, 'total' => $total]);
        }
    }

    public function test_it_33_groups_by_day_with_empty_days_as_zero(): void
    {
        $response = $this->getJson('/api/v1/dashboard/timeseries?granularity=day&'.self::DECEMBER_QUERY)
            ->assertOk()
            ->assertJsonPath('message', 'Série do dashboard.')
            ->assertJsonPath('meta', ['granularity' => 'day', 'from' => '2026-12-01', 'to' => '2026-12-31'])
            ->assertJsonCount(31, 'data')
            ->assertJsonPath('data.0', ['period_start' => '2026-12-01', 'orders_count' => 2, 'revenue_total' => 3000])
            ->assertJsonPath('data.1', ['period_start' => '2026-12-02', 'orders_count' => 0, 'revenue_total' => 0])
            ->assertJsonPath('data.2', ['period_start' => '2026-12-03', 'orders_count' => 1, 'revenue_total' => 3000])
            ->assertJsonPath('data.30', ['period_start' => '2026-12-31', 'orders_count' => 1, 'revenue_total' => 5000]);

        $this->assertSeriesMatchesRangeTotals($response->json('data'));
    }

    public function test_it_33_groups_by_week_starting_on_monday(): void
    {
        $response = $this->getJson('/api/v1/dashboard/timeseries?granularity=week&'.self::DECEMBER_QUERY)
            ->assertOk()
            ->assertJsonPath('data', [
                ['period_start' => '2026-11-30', 'orders_count' => 3, 'revenue_total' => 6000],
                ['period_start' => '2026-12-07', 'orders_count' => 1, 'revenue_total' => 4000],
                ['period_start' => '2026-12-14', 'orders_count' => 0, 'revenue_total' => 0],
                ['period_start' => '2026-12-21', 'orders_count' => 0, 'revenue_total' => 0],
                ['period_start' => '2026-12-28', 'orders_count' => 1, 'revenue_total' => 5000],
            ]);

        $this->assertSeriesMatchesRangeTotals($response->json('data'));
    }

    public function test_it_33_groups_by_month(): void
    {
        $this->getJson('/api/v1/dashboard/timeseries?granularity=month&from=2026-11-01&to=2027-02-28')
            ->assertOk()
            ->assertJsonPath('data', [
                ['period_start' => '2026-11-01', 'orders_count' => 1, 'revenue_total' => 99999],
                ['period_start' => '2026-12-01', 'orders_count' => 5, 'revenue_total' => 15000],
                ['period_start' => '2027-01-01', 'orders_count' => 1, 'revenue_total' => 88888],
                ['period_start' => '2027-02-01', 'orders_count' => 0, 'revenue_total' => 0],
            ]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'unknown granularity' => ['granularity=year&from=2026-12-01&to=2026-12-31', 'granularity'],
            'to before from' => ['granularity=day&from=2026-12-10&to=2026-12-01', 'to'],
            'day range over 92 days' => ['granularity=day&from=2026-01-01&to=2026-04-03', 'to'],
            'week range over 2 years' => ['granularity=week&from=2024-01-01&to=2026-01-01', 'to'],
            'month range over 5 years' => ['granularity=month&from=2021-01-01&to=2026-01-01', 'to'],
            'missing from' => ['granularity=day&to=2026-12-31', 'from'],
            'from not in Y-m-d' => ['granularity=day&from=01/12/2026&to=2026-12-31', 'from'],
        ];
    }

    #[DataProvider('invalidQueries')]
    public function test_it_34_rejects_invalid_query(string $query, string $field): void
    {
        $this->getJson("/api/v1/dashboard/timeseries?{$query}")
            ->assertUnprocessable()
            ->assertJsonPath('error.type', 'validation_error')
            ->assertJsonValidationErrors([$field], 'error.details');
    }

    public function test_day_range_accepts_exactly_92_days(): void
    {
        $this->getJson('/api/v1/dashboard/timeseries?granularity=day&from=2026-01-01&to=2026-04-02')
            ->assertOk()
            ->assertJsonCount(92, 'data');
    }

    /**
     * @param  list<array{period_start: string, orders_count: int, revenue_total: int}>  $series
     */
    private function assertSeriesMatchesRangeTotals(array $series): void
    {
        $this->assertSame(5, array_sum(array_column($series, 'orders_count')));
        $this->assertSame(15000, array_sum(array_column($series, 'revenue_total')));
    }
}

<?php

namespace App\Actions\Dashboard;

use App\Enums\TimeseriesGranularity;
use App\Models\Order;
use App\Support\DataVersion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class GetDashboardTimeseries
{
    private const TTL_SECONDS = 3600;

    public function __construct(private DataVersion $dataVersion) {}

    /**
     * @return list<array{period_start: string, orders_count: int, revenue_total: int}>
     */
    public function handle(TimeseriesGranularity $granularity, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $key = sprintf(
            'dashboard:timeseries:%s:%s:%s:v%d',
            $granularity->value,
            $from->toDateString(),
            $to->toDateString(),
            $this->dataVersion->current(),
        );

        return Cache::remember($key, self::TTL_SECONDS, fn (): array => $this->fillPeriods(
            $granularity,
            $from,
            $to,
            $this->aggregate($granularity, $from, $to),
        ));
    }

    /**
     * @param  array<string, array{orders_count: int, revenue_total: int}>  $totalsByPeriod
     * @return list<array{period_start: string, orders_count: int, revenue_total: int}>
     */
    public function fillPeriods(TimeseriesGranularity $granularity, CarbonImmutable $from, CarbonImmutable $to, array $totalsByPeriod): array
    {
        $series = [];

        for ($period = $granularity->periodStart($from); $period->lte($to); $period = $granularity->nextPeriod($period)) {
            $periodStart = $period->toDateString();

            $series[] = [
                'period_start' => $periodStart,
                'orders_count' => $totalsByPeriod[$periodStart]['orders_count'] ?? 0,
                'revenue_total' => $totalsByPeriod[$periodStart]['revenue_total'] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * @return array<string, array{orders_count: int, revenue_total: int}>
     */
    private function aggregate(TimeseriesGranularity $granularity, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Order::query()
            ->toBase()
            ->selectRaw('date_trunc(?, created_at)::date as period_start', [$granularity->value])
            ->selectRaw('count(*) as orders_count, sum(total) as revenue_total')
            ->where('created_at', '>=', $from->startOfDay())
            ->where('created_at', '<', $to->addDay()->startOfDay())
            ->groupBy('period_start')
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (string) $row->period_start => [
                    'orders_count' => (int) $row->orders_count,
                    'revenue_total' => (int) $row->revenue_total,
                ],
            ])
            ->all();
    }
}

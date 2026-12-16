<?php

namespace App\Actions\Dashboard;

use App\Models\Order;
use App\Support\DataVersion;
use Illuminate\Support\Facades\Cache;

class GetDashboardSummary
{
    private const TTL_SECONDS = 3600;

    public function __construct(private DataVersion $dataVersion) {}

    /**
     * @return array{data: array{orders_count: int, revenue_total: int, average_ticket: int}, generated_at: string}
     */
    public function handle(): array
    {
        $key = "dashboard:summary:v{$this->dataVersion->current()}";

        return Cache::remember($key, self::TTL_SECONDS, function (): array {
            $totals = Order::query()
                ->toBase()
                ->selectRaw('count(*) as orders_count, coalesce(sum(total), 0) as revenue_total')
                ->first();

            $ordersCount = (int) $totals?->orders_count;
            $revenueTotal = (int) $totals?->revenue_total;

            return [
                'data' => [
                    'orders_count' => $ordersCount,
                    'revenue_total' => $revenueTotal,
                    'average_ticket' => $ordersCount === 0 ? 0 : intdiv($revenueTotal, $ordersCount),
                ],
                'generated_at' => now()->toIso8601ZuluString(),
            ];
        });
    }
}

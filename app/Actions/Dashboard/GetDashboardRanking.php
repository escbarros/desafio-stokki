<?php

namespace App\Actions\Dashboard;

use App\Support\DataVersion;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class GetDashboardRanking
{
    private const TTL_SECONDS = 3600;

    public function __construct(private DataVersion $dataVersion) {}

    /**
     * @return LengthAwarePaginator<int, array{id: int, name: string, orders_count: int, quantity: int, revenue: int}>
     */
    public function handle(
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        ?string $search,
        string $sort,
        string $direction,
        int $perPage,
        int $page,
    ): LengthAwarePaginator {
        $rows = collect($this->aggregated($from, $to))
            ->when($search !== null && $search !== '', fn (Collection $rows): Collection => $rows
                ->filter(fn (array $row): bool => Str::contains($row['name'], $search, ignoreCase: true)));

        $sorted = $rows->sort(function (array $a, array $b) use ($sort, $direction): int {
            $comparison = $direction === 'asc' ? $a[$sort] <=> $b[$sort] : $b[$sort] <=> $a[$sort];

            return $comparison !== 0 ? $comparison : strcmp($a['name'], $b['name']);
        })->values();

        return new LengthAwarePaginator(
            $sorted->forPage($page, $perPage)->values()->all(),
            $sorted->count(),
            $perPage,
            $page,
        );
    }

    abstract protected function cacheName(): string;

    abstract protected function foreignKey(): string;

    abstract protected function relatedTable(): string;

    /**
     * @return list<array{id: int, name: string, orders_count: int, quantity: int, revenue: int}>
     */
    private function aggregated(?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        $key = sprintf(
            'dashboard:%s:%s:%s:v%d',
            $this->cacheName(),
            $from?->toDateString() ?? 'start',
            $to?->toDateString() ?? 'end',
            $this->dataVersion->current(),
        );

        return Cache::remember($key, self::TTL_SECONDS, fn (): array => DB::table('orders')
            ->join($this->relatedTable(), "{$this->relatedTable()}.id", '=', "orders.{$this->foreignKey()}")
            ->when($from, fn ($query) => $query->where('orders.created_at', '>=', $from?->startOfDay()))
            ->when($to, fn ($query) => $query->where('orders.created_at', '<', $to?->addDay()->startOfDay()))
            ->groupBy("{$this->relatedTable()}.id", "{$this->relatedTable()}.name")
            ->selectRaw("{$this->relatedTable()}.id, {$this->relatedTable()}.name")
            ->selectRaw('count(*) as orders_count, sum(orders.quantity) as quantity, sum(orders.total) as revenue')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'orders_count' => (int) $row->orders_count,
                'quantity' => (int) $row->quantity,
                'revenue' => (int) $row->revenue,
            ])
            ->all());
    }
}

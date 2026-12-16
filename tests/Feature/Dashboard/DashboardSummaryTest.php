<?php

namespace Tests\Feature\Dashboard;

use App\Models\Order;
use App\Support\DataVersion;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_31_sums_orders_and_revenue(): void
    {
        foreach ([1000, 2000, 3000] as $total) {
            Order::factory()->create(['total' => $total]);
        }

        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('code', 200)
            ->assertJsonPath('message', 'Resumo do dashboard.')
            ->assertJsonPath('data', [
                'orders_count' => 3,
                'revenue_total' => 6000,
                'average_ticket' => 2000,
            ])
            ->assertJsonPath('error', null)
            ->assertJsonStructure(['meta' => ['generated_at']]);
    }

    public function test_it_32_serves_cached_summary_until_orders_change(): void
    {
        Order::factory()->create(['total' => 1000]);
        $this->getJson('/api/v1/dashboard/summary')->assertOk();

        $aggregateQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$aggregateQueries): void {
            if (Str::contains($query->sql, 'from "orders"')) {
                $aggregateQueries++;
            }
        });

        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.orders_count', 1);
        $this->assertSame(0, $aggregateQueries);

        Order::factory()->create(['total' => 3000]);
        app(DataVersion::class)->increment();

        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data', [
                'orders_count' => 2,
                'revenue_total' => 4000,
                'average_ticket' => 2000,
            ]);
        $this->assertSame(1, $aggregateQueries);
    }

    public function test_summary_without_orders_returns_zeros(): void
    {
        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data', [
                'orders_count' => 0,
                'revenue_total' => 0,
                'average_ticket' => 0,
            ]);
    }
}

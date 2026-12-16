<?php

namespace Tests\Feature\Dashboard;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardRankingTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function rankings(): array
    {
        return [
            'products' => ['top-products', 'product_id'],
            'customers' => ['top-customers', 'customer_id'],
        ];
    }

    private function seedRankingData(string $foreignKey): void
    {
        $entities = [];

        foreach (['Notebook Gamer', 'Mouse Sem Fio', 'Teclado Mecânico'] as $name) {
            $entities[$name] = $foreignKey === 'product_id'
                ? Product::factory()->create(['name' => $name])
                : Customer::factory()->create(['name' => $name]);
        }

        $rows = [
            ['Notebook Gamer', 2, 10000, '2026-12-01 10:00:00'],
            ['Notebook Gamer', 3, 20000, '2026-12-10 10:00:00'],
            ['Mouse Sem Fio', 10, 5000, '2026-12-05 10:00:00'],
            ['Teclado Mecânico', 1, 30000, '2026-11-20 10:00:00'],
            ['Teclado Mecânico', 1, 1000, '2026-12-20 10:00:00'],
            ['Teclado Mecânico', 4, 2000, '2026-12-21 10:00:00'],
        ];

        foreach ($rows as [$name, $quantity, $total, $createdAt]) {
            Order::factory()->create([
                $foreignKey => $entities[$name]->id,
                'quantity' => $quantity,
                'total' => $total,
                'created_at' => $createdAt,
            ]);
        }

    }

    #[DataProvider('rankings')]
    public function test_it_aggregates_orders_per_entity(string $path, string $foreignKey): void
    {
        $this->seedRankingData($foreignKey);

        $response = $this->getJson("/api/v1/dashboard/{$path}")->assertOk();

        $response->assertJsonPath('code', 200)
            ->assertJsonPath('error', null)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Teclado Mecânico')
            ->assertJsonPath('data.0.orders_count', 3)
            ->assertJsonPath('data.0.quantity', 6)
            ->assertJsonPath('data.0.revenue', 33000)
            ->assertJsonPath('data.1.name', 'Notebook Gamer')
            ->assertJsonPath('data.1.orders_count', 2)
            ->assertJsonPath('data.1.quantity', 5)
            ->assertJsonPath('data.1.revenue', 30000)
            ->assertJsonPath('data.2.name', 'Mouse Sem Fio')
            ->assertJsonStructure(['data' => [['id', 'name', 'orders_count', 'quantity', 'revenue']]]);
    }

    #[DataProvider('rankings')]
    public function test_it_filters_by_date_range(string $path, string $foreignKey): void
    {
        $this->seedRankingData($foreignKey);

        $this->getJson("/api/v1/dashboard/{$path}?from=2026-12-01&to=2026-12-10")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Notebook Gamer')
            ->assertJsonPath('data.0.revenue', 30000)
            ->assertJsonPath('data.1.name', 'Mouse Sem Fio');

        $this->getJson("/api/v1/dashboard/{$path}?from=2026-12-20")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.revenue', 3000);

        $this->getJson("/api/v1/dashboard/{$path}?to=2026-11-30")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.revenue', 30000);
    }

    #[DataProvider('rankings')]
    public function test_it_searches_by_name_ignoring_case(string $path, string $foreignKey): void
    {
        $this->seedRankingData($foreignKey);

        $this->getJson("/api/v1/dashboard/{$path}?search=MOUSE")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mouse Sem Fio')
            ->assertJsonPath('meta.total', 1);
    }

    #[DataProvider('rankings')]
    public function test_it_sorts_in_both_directions(string $path, string $foreignKey): void
    {
        $this->seedRankingData($foreignKey);

        $this->getJson("/api/v1/dashboard/{$path}?sort=quantity&direction=desc")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Mouse Sem Fio')
            ->assertJsonPath('data.2.name', 'Notebook Gamer');

        $this->getJson("/api/v1/dashboard/{$path}?sort=quantity&direction=asc")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Notebook Gamer')
            ->assertJsonPath('data.2.name', 'Mouse Sem Fio');

        $this->getJson("/api/v1/dashboard/{$path}?sort=orders_count&direction=asc")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Mouse Sem Fio')
            ->assertJsonPath('data.2.name', 'Teclado Mecânico');

        $this->getJson("/api/v1/dashboard/{$path}?sort=revenue&direction=asc")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Mouse Sem Fio')
            ->assertJsonPath('data.2.name', 'Teclado Mecânico');
    }

    #[DataProvider('rankings')]
    public function test_it_paginates_with_meta(string $path, string $foreignKey): void
    {
        $this->seedRankingData($foreignKey);

        $this->getJson("/api/v1/dashboard/{$path}?per_page=2&page=2")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mouse Sem Fio')
            ->assertJsonPath('meta', [
                'current_page' => 2,
                'per_page' => 2,
                'total' => 3,
                'last_page' => 2,
            ]);

        $this->getJson("/api/v1/dashboard/{$path}")
            ->assertOk()
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'short search' => [['search' => 'a'], 'search'],
            'bad sort' => [['sort' => 'name'], 'sort'],
            'bad direction' => [['direction' => 'up'], 'direction'],
            'per page too large' => [['per_page' => 51], 'per_page'],
            'per page zero' => [['per_page' => 0], 'per_page'],
            'page zero' => [['page' => 0], 'page'],
            'bad date' => [['from' => '01/12/2026'], 'from'],
            'to before from' => [['from' => '2026-12-10', 'to' => '2026-12-01'], 'to'],
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('invalidQueries')]
    public function test_it_rejects_invalid_parameters(array $query, string $field): void
    {
        foreach (['top-products', 'top-customers'] as $path) {
            $this->getJson("/api/v1/dashboard/{$path}?".http_build_query($query))
                ->assertStatus(422)
                ->assertJsonPath('code', 422)
                ->assertJsonValidationErrors($field, 'error.details');
        }
    }

    #[DataProvider('rankings')]
    public function test_it_serves_cached_ranking_until_data_version_changes(string $path, string $foreignKey): void
    {
        $this->seedRankingData($foreignKey);
        $this->getJson("/api/v1/dashboard/{$path}")->assertOk();

        $existingId = Order::query()->value($foreignKey);
        $aggregateQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$aggregateQueries): void {
            if (Str::contains($query->sql, 'from "orders"')) {
                $aggregateQueries++;
            }
        });

        $this->getJson("/api/v1/dashboard/{$path}?sort=quantity&search=note")->assertOk();
        $this->assertSame(0, $aggregateQueries);

        Order::factory()->create([$foreignKey => $existingId, 'total' => 1]);
        app(DataVersion::class)->increment();

        $this->getJson("/api/v1/dashboard/{$path}")->assertOk();
        $this->assertSame(1, $aggregateQueries);
    }
}

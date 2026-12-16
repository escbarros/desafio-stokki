<?php

namespace Tests\Feature\Exports;

use App\Jobs\GenerateOrdersCsv;
use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Export;
use App\Models\Order;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExportFiltersTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @var array<string, int>
     */
    private array $entityIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        Redis::del('data_version');
    }

    public function test_it_stores_and_returns_the_entity_filters(): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $carrier = Carrier::factory()->create();

        $response = $this->postJson('/api/v1/exports', [
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'carrier_id' => $carrier->id,
        ]);

        $response->assertAccepted()
            ->assertJsonPath('data.filters.customer_id', $customer->id)
            ->assertJsonPath('data.filters.customer_name', $customer->name)
            ->assertJsonPath('data.filters.product_id', $product->id)
            ->assertJsonPath('data.filters.product_name', $product->name)
            ->assertJsonPath('data.filters.carrier_id', $carrier->id)
            ->assertJsonPath('data.filters.carrier_name', $carrier->name);
        $this->assertDatabaseHas('exports', [
            'id' => $response->json('data.id'),
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'carrier_id' => $carrier->id,
        ]);
        Queue::assertPushed(GenerateOrdersCsv::class, 1);
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function invalidFilters(): array
    {
        return [
            'unknown customer' => ['customer_id', 999999, 'O valor selecionado para cliente é inválido.'],
            'unknown product' => ['product_id', 999999, 'O valor selecionado para produto é inválido.'],
            'unknown carrier' => ['carrier_id', 999999, 'O valor selecionado para transportadora é inválido.'],
            'non numeric customer' => ['customer_id', 'abc', 'O campo cliente deve ser um número inteiro.'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_entity_filter_is_rejected(string $field, mixed $value, string $message): void
    {
        Queue::fake([GenerateOrdersCsv::class]);

        $this->postJson('/api/v1/exports', [$field => $value])
            ->assertUnprocessable()
            ->assertJsonPath("error.details.{$field}", [$message]);

        $this->assertDatabaseEmpty('exports');
        Queue::assertNotPushed(GenerateOrdersCsv::class);
    }

    public function test_soft_deleted_carrier_is_accepted(): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        $carrier = Carrier::factory()->create();
        $carrier->delete();

        $this->postJson('/api/v1/exports', ['carrier_id' => $carrier->id])
            ->assertAccepted()
            ->assertJsonPath('data.filters.carrier_name', $carrier->name);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function entityFilters(): array
    {
        return [
            'customer' => ['customer_id'],
            'product' => ['product_id'],
            'carrier' => ['carrier_id'],
        ];
    }

    #[DataProvider('entityFilters')]
    public function test_same_entity_filter_and_version_is_reused(string $field): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        $id = $this->entityId($field);
        $export = Export::factory()->completed()->create([
            $field => $id,
            'data_version' => app(DataVersion::class)->increment(),
        ]);
        Storage::fake();

        $this->postJson('/api/v1/exports', [$field => $id])
            ->assertOk()
            ->assertJsonPath('data.id', $export->id);

        $this->assertDatabaseCount('exports', 1);
        Queue::assertNotPushed(GenerateOrdersCsv::class);
    }

    #[DataProvider('entityFilters')]
    public function test_unfiltered_request_does_not_reuse_filtered_export(string $field): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        Export::factory()->completed()->create([
            $field => $this->entityId($field),
            'data_version' => app(DataVersion::class)->increment(),
        ]);

        $this->postJson('/api/v1/exports')->assertAccepted();

        $this->assertDatabaseCount('exports', 2);
        Queue::assertPushed(GenerateOrdersCsv::class, 1);
    }

    #[DataProvider('entityFilters')]
    public function test_filtered_request_does_not_reuse_unfiltered_or_other_export(string $field): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        $version = app(DataVersion::class)->increment();
        Export::factory()->completed()->create(['data_version' => $version]);
        $other = match ($field) {
            'customer_id' => Customer::factory()->create()->id,
            'product_id' => Product::factory()->create()->id,
            default => Carrier::factory()->create()->id,
        };
        Export::factory()->completed()->create([$field => $other, 'data_version' => $version]);

        $this->postJson('/api/v1/exports', [$field => $this->entityId($field)])->assertAccepted();

        $this->assertDatabaseCount('exports', 3);
        Queue::assertPushed(GenerateOrdersCsv::class, 1);
    }

    public function test_job_exports_only_orders_matching_all_entity_filters(): void
    {
        Storage::fake();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $carrier = Carrier::factory()->create();
        $match = Order::factory()->create([
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'carrier_id' => $carrier->id,
        ]);
        Order::factory()->create(['customer_id' => $customer->id, 'product_id' => $product->id]);
        Order::factory()->create(['customer_id' => $customer->id, 'carrier_id' => $carrier->id]);
        Order::factory()->create(['product_id' => $product->id, 'carrier_id' => $carrier->id]);
        $export = Export::factory()->create([
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'carrier_id' => $carrier->id,
        ]);

        GenerateOrdersCsv::dispatchSync($export);

        $export->refresh();
        $this->assertSame(1, $export->rows_count);
        $lines = explode("\r\n", rtrim(Storage::get($export->s3_key), "\r\n"));
        $this->assertCount(2, $lines);
        $this->assertSame($match->id, (int) $lines[1]);
    }

    #[DataProvider('entityFilters')]
    public function test_job_filters_by_a_single_entity(string $field): void
    {
        Storage::fake();
        $id = $this->entityId($field);
        $matching = Order::factory()->count(2)->create([$field => $id]);
        Order::factory()->count(3)->create();
        $export = Export::factory()->create([$field => $id]);

        GenerateOrdersCsv::dispatchSync($export);

        $lines = explode("\r\n", rtrim(Storage::get($export->refresh()->s3_key), "\r\n"));
        $this->assertSame(2, $export->rows_count);
        $this->assertSame($matching->pluck('id')->all(), array_map(fn (string $line): int => (int) $line, array_slice($lines, 1)));
    }

    public function test_job_exports_orders_of_a_soft_deleted_carrier(): void
    {
        Storage::fake();
        $carrier = Carrier::factory()->create();
        Order::factory()->create(['carrier_id' => $carrier->id]);
        $carrier->delete();
        $export = Export::factory()->create(['carrier_id' => $carrier->id]);

        GenerateOrdersCsv::dispatchSync($export);

        $this->assertSame(1, $export->refresh()->rows_count);
    }

    public function test_list_shows_filter_names(): void
    {
        $customer = Customer::factory()->create();
        Export::factory()->create(['customer_id' => $customer->id]);

        $this->getJson('/api/v1/exports')
            ->assertOk()
            ->assertJsonPath('data.0.filters.customer_name', $customer->name)
            ->assertJsonPath('data.0.filters.product_name', null);
    }

    private function entityId(string $field): int
    {
        return $this->entityIds[$field] ??= match ($field) {
            'customer_id' => Customer::factory()->create()->id,
            'product_id' => Product::factory()->create()->id,
            default => Carrier::factory()->create()->id,
        };
    }
}

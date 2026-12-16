<?php

namespace Tests\Feature\Orders;

use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Redis;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::del('data_version');
    }

    public function test_it_01_lists_fifty_orders_newest_first(): void
    {
        Order::factory()->count(120)->create();

        $response = $this->getJson('/api/v1/orders');

        $response->assertOk()
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonPath('meta.has_more', true)
            ->assertJsonPath('meta.prev_cursor', null)
            ->assertJsonStructure([
                'data' => [['id', 'description', 'quantity', 'total', 'customer' => ['id', 'name'], 'product' => ['id', 'name', 'price'], 'carrier' => ['id', 'name'], 'created_at', 'updated_at']],
                'meta' => ['next_cursor'],
            ]);

        $ids = $response->json('data.*.id');
        $sorted = $ids;
        rsort($sorted);
        $this->assertSame($sorted, $ids);
        $this->assertNotNull($response->json('meta.next_cursor'));
    }

    public function test_it_02_cursor_pagination_does_not_repeat_or_skip_orders(): void
    {
        Order::factory()->count(120)->create();

        $first = $this->getJson('/api/v1/orders');
        $second = $this->getJson('/api/v1/orders?cursor='.$first->json('meta.next_cursor'));
        $third = $this->getJson('/api/v1/orders?cursor='.$second->json('meta.next_cursor'));

        $this->assertCount(50, $second->json('data'));
        $this->assertCount(20, $third->json('data'));
        $third->assertJsonPath('meta.has_more', false);

        $all = [...$first->json('data.*.id'), ...$second->json('data.*.id'), ...$third->json('data.*.id')];
        $this->assertCount(120, array_unique($all));

        $previous = $this->getJson('/api/v1/orders?cursor='.$third->json('meta.prev_cursor'));
        $this->assertSame($second->json('data.*.id'), $previous->json('data.*.id'));
    }

    #[TestWith([0])]
    #[TestWith([101])]
    public function test_it_03_rejects_per_page_out_of_range(int $perPage): void
    {
        $this->getJson("/api/v1/orders?per_page={$perPage}")
            ->assertUnprocessable()
            ->assertJsonPath('error.type', 'validation_error')
            ->assertJsonStructure(['error' => ['details' => ['per_page']]]);
    }

    public function test_it_04_invalid_cursor_returns_400(): void
    {
        $this->getJson('/api/v1/orders?cursor=abc')
            ->assertBadRequest()
            ->assertJsonPath('code', 400)
            ->assertJsonPath('error.type', 'bad_request')
            ->assertJsonPath('data', null);
    }

    public function test_it_05_searches_by_customer_name(): void
    {
        $maria = Customer::factory()->create(['name' => 'Maria Souza']);
        $joao = Customer::factory()->create(['name' => 'João Lima']);
        Order::factory()->count(3)->for($maria)->create();
        Order::factory()->count(3)->for($joao)->create();

        $response = $this->getJson('/api/v1/orders?search=mari');

        $response->assertOk()->assertJsonCount(3, 'data');
        $this->assertSame([$maria->id], array_values(array_unique($response->json('data.*.customer.id'))));
    }

    public function test_it_06_search_without_match_returns_empty_list_and_short_search_is_rejected(): void
    {
        Order::factory()->count(2)->create();

        $this->getJson('/api/v1/orders?search=inexistente')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.has_more', false);

        $this->getJson('/api/v1/orders?search=a')
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['search']]]);
    }

    public function test_it_07_filters_by_customer_and_carrier(): void
    {
        $customers = Customer::factory()->count(2)->create();
        $carriers = Carrier::factory()->count(2)->create();
        $target = Order::factory()->for($customers[0])->for($carriers[0])->create();
        $sameCustomer = Order::factory()->for($customers[0])->for($carriers[1])->create();
        $sameCarrier = Order::factory()->for($customers[1])->for($carriers[0])->create();
        Order::factory()->for($customers[1])->for($carriers[1])->create();

        $byCustomer = $this->getJson("/api/v1/orders?customer_id={$customers[0]->id}");
        $byCarrier = $this->getJson("/api/v1/orders?carrier_id={$carriers[0]->id}");
        $both = $this->getJson("/api/v1/orders?customer_id={$customers[0]->id}&carrier_id={$carriers[0]->id}");

        $this->assertEqualsCanonicalizing([$target->id, $sameCustomer->id], $byCustomer->json('data.*.id'));
        $this->assertEqualsCanonicalizing([$target->id, $sameCarrier->id], $byCarrier->json('data.*.id'));
        $this->assertSame([$target->id], $both->json('data.*.id'));
    }

    public function test_it_08_shows_complete_order(): void
    {
        $order = Order::factory()->create(['quantity' => 2]);

        $this->getJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Pedido encontrado.')
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonPath('data.total', $order->product->price * 2)
            ->assertJsonPath('data.customer.id', $order->customer_id)
            ->assertJsonPath('data.product.price', $order->product->price)
            ->assertJsonPath('data.carrier.id', $order->carrier_id)
            ->assertJsonPath('data.created_at', $order->created_at->toIso8601ZuluString());
    }

    public function test_it_09_missing_order_returns_404(): void
    {
        $this->getJson('/api/v1/orders/999999')
            ->assertNotFound()
            ->assertJsonPath('error.type', 'not_found')
            ->assertJsonPath('data', null)
            ->assertJsonPath('error.details', null);
    }

    public function test_it_10_creates_order_with_calculated_total(): void
    {
        $payload = $this->payload(['quantity' => 2], 449900);

        $this->postJson('/api/v1/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('message', 'Pedido criado.')
            ->assertJsonPath('data.total', 899800);

        $this->assertDatabaseHas('orders', [...$payload, 'total' => 899800]);
    }

    public function test_it_11_ignores_total_sent_in_body(): void
    {
        $payload = $this->payload(['quantity' => 2], 449900);

        $this->postJson('/api/v1/orders', [...$payload, 'total' => 1])->assertCreated();

        $this->assertDatabaseHas('orders', ['total' => 899800]);
    }

    public function test_it_12_missing_fields_return_errors_per_field(): void
    {
        $this->postJson('/api/v1/orders', [])
            ->assertUnprocessable()
            ->assertJsonPath('error.type', 'validation_error')
            ->assertJsonStructure(['error' => ['details' => ['description', 'customer_id', 'product_id', 'carrier_id', 'quantity']]]);

        $this->assertDatabaseCount('orders', 0);
    }

    #[TestWith(['customer_id'])]
    #[TestWith(['product_id'])]
    #[TestWith(['carrier_id'])]
    public function test_it_13_rejects_nonexistent_relations(string $field): void
    {
        $payload = [...$this->payload(), $field => 999999];

        $this->postJson('/api/v1/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => [$field]]]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_14_rejects_soft_deleted_carrier(): void
    {
        $carrier = Carrier::factory()->create(['deleted_at' => now()]);

        $this->postJson('/api/v1/orders', [...$this->payload(), 'carrier_id' => $carrier->id])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['carrier_id']]]);

        $this->assertDatabaseCount('orders', 0);
    }

    #[TestWith([0])]
    #[TestWith([10000])]
    #[TestWith([1.5])]
    #[TestWith(['dois'])]
    public function test_it_15_rejects_quantity_out_of_range(int|float|string $quantity): void
    {
        $this->postJson('/api/v1/orders', [...$this->payload(), 'quantity' => $quantity])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['quantity']]]);
    }

    public function test_it_16_update_recalculates_total(): void
    {
        $product = Product::factory()->create(['price' => 449900]);
        $order = Order::factory()->for($product)->create(['quantity' => 2]);

        $this->putJson("/api/v1/orders/{$order->id}", [
            'description' => $order->description,
            'customer_id' => $order->customer_id,
            'product_id' => $product->id,
            'carrier_id' => $order->carrier_id,
            'quantity' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('data.total', 1349700);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'total' => 1349700]);
    }

    public function test_it_17_deletes_order(): void
    {
        $order = Order::factory()->create();

        $this->deleteJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Pedido excluído.')
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->getJson("/api/v1/orders/{$order->id}")->assertNotFound();
        $this->deleteJson("/api/v1/orders/{$order->id}")->assertNotFound();
    }

    public function test_it_18_writes_increment_data_version_and_validation_errors_do_not(): void
    {
        $dataVersion = app(DataVersion::class);

        $created = $this->postJson('/api/v1/orders', $this->payload(['quantity' => 1]))->json('data');
        $this->assertSame(1, $dataVersion->current());

        $this->putJson("/api/v1/orders/{$created['id']}", [
            'description' => 'Outra descrição',
            'customer_id' => $created['customer']['id'],
            'product_id' => $created['product']['id'],
            'carrier_id' => $created['carrier']['id'],
            'quantity' => 2,
        ])->assertOk();
        $this->assertSame(2, $dataVersion->current());

        $this->postJson('/api/v1/orders', [])->assertUnprocessable();
        $this->assertSame(2, $dataVersion->current());

        $this->deleteJson("/api/v1/orders/{$created['id']}")->assertOk();
        $this->assertSame(3, $dataVersion->current());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = [], int $price = 100000): array
    {
        return [
            'description' => 'Notebook para o setor financeiro',
            'customer_id' => Customer::factory()->create()->id,
            'product_id' => Product::factory()->create(['price' => $price])->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'quantity' => 1,
            ...$overrides,
        ];
    }
}

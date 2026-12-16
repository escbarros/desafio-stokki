<?php

namespace Tests\Feature\Actions\Orders;

use App\Actions\Orders\CreateOrder;
use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Tests\TestCase;

class CreateOrderTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::del('data_version');
    }

    /**
     * @return array{description: string, customer_id: int, product_id: int, carrier_id: int, quantity: int}
     */
    private function orderData(Product $product, int $quantity): array
    {
        return [
            'description' => 'Notebook para o setor financeiro',
            'customer_id' => Customer::factory()->create()->id,
            'product_id' => $product->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'quantity' => $quantity,
        ];
    }

    public function test_creates_order_with_total_calculated_from_product_price(): void
    {
        $product = Product::factory()->create(['price' => 449900]);
        $data = $this->orderData($product, 2);

        $order = app(CreateOrder::class)->handle($data);

        $this->assertDatabaseHas('orders', [...$data, 'id' => $order->id, 'total' => 899800]);
    }

    public function test_ignores_total_sent_in_input(): void
    {
        $product = Product::factory()->create(['price' => 1000]);

        $order = app(CreateOrder::class)->handle([...$this->orderData($product, 3), 'total' => 1]);

        $this->assertSame(3000, $order->fresh()?->total);
    }

    public function test_increments_data_version(): void
    {
        $product = Product::factory()->create();

        app(CreateOrder::class)->handle($this->orderData($product, 1));

        $this->assertSame(1, app(DataVersion::class)->current());
    }

    public function test_does_not_create_order_nor_increment_version_when_product_does_not_exist(): void
    {
        $data = [...$this->orderData(Product::factory()->create(), 1), 'product_id' => 999999];

        $this->assertThrows(fn () => app(CreateOrder::class)->handle($data), ModelNotFoundException::class);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, app(DataVersion::class)->current());
    }

    public function test_rolls_back_order_when_data_version_increment_fails(): void
    {
        $data = $this->orderData(Product::factory()->create(), 1);
        $this->mock(DataVersion::class)->shouldReceive('increment')->once()->andThrow(new RuntimeException('Redis down'));

        $this->assertThrows(fn () => app(CreateOrder::class)->handle($data), RuntimeException::class);

        $this->assertDatabaseCount('orders', 0);
    }
}

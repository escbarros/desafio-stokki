<?php

namespace Tests\Feature\Actions\Orders;

use App\Actions\Orders\UpdateOrder;
use App\Models\Order;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class UpdateOrderTest extends TestCase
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
    private function dataFrom(Order $order): array
    {
        return [
            'description' => $order->description,
            'customer_id' => $order->customer_id,
            'product_id' => $order->product_id,
            'carrier_id' => $order->carrier_id,
            'quantity' => $order->quantity,
        ];
    }

    public function test_recalculates_total_with_new_product_and_quantity(): void
    {
        $order = Order::factory()->create();
        $newProduct = Product::factory()->create(['price' => 2500]);

        app(UpdateOrder::class)->handle($order, [...$this->dataFrom($order), 'product_id' => $newProduct->id, 'quantity' => 4]);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'product_id' => $newProduct->id, 'quantity' => 4, 'total' => 10000]);
    }

    public function test_recalculates_total_with_current_product_price(): void
    {
        $product = Product::factory()->create(['price' => 1000]);
        $order = Order::factory()->for($product)->create(['quantity' => 2]);
        $product->update(['price' => 1500]);

        app(UpdateOrder::class)->handle($order, $this->dataFrom($order));

        $this->assertSame(3000, $order->fresh()?->total);
    }

    public function test_increments_data_version(): void
    {
        $order = Order::factory()->create();

        app(UpdateOrder::class)->handle($order, [...$this->dataFrom($order), 'description' => 'Nova descrição']);

        $this->assertSame(1, app(DataVersion::class)->current());
    }

    public function test_does_not_increment_data_version_when_nothing_changes(): void
    {
        $order = Order::factory()->create();

        app(UpdateOrder::class)->handle($order, $this->dataFrom($order));

        $this->assertSame(0, app(DataVersion::class)->current());
    }
}

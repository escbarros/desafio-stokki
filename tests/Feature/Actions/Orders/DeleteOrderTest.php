<?php

namespace Tests\Feature\Actions\Orders;

use App\Actions\Orders\DeleteOrder;
use App\Models\Order;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class DeleteOrderTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::del('data_version');
    }

    public function test_deletes_order_permanently(): void
    {
        $order = Order::factory()->create();

        app(DeleteOrder::class)->handle($order);

        $this->assertModelMissing($order);
    }

    public function test_increments_data_version(): void
    {
        $order = Order::factory()->create();

        app(DeleteOrder::class)->handle($order);

        $this->assertSame(1, app(DataVersion::class)->current());
    }
}

<?php

namespace Tests\Feature\Database;

use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\DataVersion;
use Database\Seeders\OrderSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class OrderSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_47_seeders_create_consistent_orders(): void
    {
        $this->app->instance(OrderSeeder::class, new OrderSeeder(10_000));

        $this->seed();

        $this->assertSame(10_000, Order::query()->count());
        $this->assertSame(10, Customer::query()->count());
        $this->assertSame(12, Product::query()->count());
        $this->assertSame(5, Carrier::query()->count());
        $this->assertSame(10_000, Order::query()
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->join('products', 'products.id', '=', 'orders.product_id')
            ->join('carriers', 'carriers.id', '=', 'orders.carrier_id')
            ->whereColumn('orders.total', DB::raw('products.price * orders.quantity'))
            ->count());
        $this->assertSame(0, Order::query()
            ->whereNotBetween('created_at', [now()->subDays(731), now()->addMinute()])
            ->count());
    }

    public function test_uses_existing_carriers_instead_of_creating_new_ones(): void
    {
        $carrier = Carrier::factory()->create();
        Customer::factory()->create();
        Product::factory()->create();

        $this->app->instance(OrderSeeder::class, new OrderSeeder(100));

        $this->seed(OrderSeeder::class);

        $this->assertSame(1, Carrier::query()->count());
        $this->assertSame(100, Order::query()->where('carrier_id', $carrier->id)->count());
    }

    public function test_increments_data_version(): void
    {
        Redis::del('data_version');
        Customer::factory()->create();
        Product::factory()->create();

        $this->app->instance(OrderSeeder::class, new OrderSeeder(1));

        $this->seed(OrderSeeder::class);

        $this->assertSame(1, app(DataVersion::class)->current());
    }
}

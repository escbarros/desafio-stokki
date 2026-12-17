<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\StokkiServer;
use App\Mcp\Tools\CreateOrderTool;
use App\Mcp\Tools\GetDashboardSummaryTool;
use App\Mcp\Tools\GetOrderTool;
use App\Mcp\Tools\GetTopCustomersTool;
use App\Mcp\Tools\GetTopProductsTool;
use App\Mcp\Tools\SearchOrdersTool;
use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class StokkiServerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::del('data_version');
    }

    public function test_search_orders_pages_with_cursor_and_reports_total(): void
    {
        Order::factory()->count(30)->create();

        $first = StokkiServer::tool(SearchOrdersTool::class, ['per_page' => 20]);

        $first->assertOk()
            ->assertStructuredContentCount(20, 'orders')
            ->assertStructuredContentPath('total', 30);

        $nextCursor = null;
        $first->assertStructuredContent(function ($json) use (&$nextCursor): void {
            $nextCursor = $json->toArray()['next_cursor'];
            $json->etc();
        });

        StokkiServer::tool(SearchOrdersTool::class, ['per_page' => 20, 'cursor' => $nextCursor])
            ->assertOk()
            ->assertStructuredContentCount(10, 'orders')
            ->assertStructuredContentPath('next_cursor', null);
    }

    public function test_search_orders_filters_by_customer_name(): void
    {
        $customer = Customer::factory()->create(['name' => 'Marina Tavares']);
        Order::factory()->count(3)->for($customer)->create();
        Order::factory()->count(5)->create();

        StokkiServer::tool(SearchOrdersTool::class, ['search' => 'Tavares'])
            ->assertOk()
            ->assertStructuredContentCount(3, 'orders')
            ->assertStructuredContentPath('orders.0.customer.name', 'Marina Tavares');
    }

    public function test_search_orders_rejects_invalid_arguments(): void
    {
        StokkiServer::tool(SearchOrdersTool::class, ['search' => 'a'])->assertHasErrors();
        StokkiServer::tool(SearchOrdersTool::class, ['cursor' => 'invalid'])->assertHasErrors();
    }

    public function test_get_order_returns_the_order(): void
    {
        $order = Order::factory()->create(['quantity' => 3]);

        StokkiServer::tool(GetOrderTool::class, ['id' => $order->id])
            ->assertOk()
            ->assertStructuredContentPath('order.id', $order->id)
            ->assertStructuredContentPath('order.quantity', 3)
            ->assertStructuredContentPath('order.total', $order->total);
    }

    public function test_get_order_reports_missing_order(): void
    {
        StokkiServer::tool(GetOrderTool::class, ['id' => 999999])
            ->assertHasErrors([__('api.errors.not_found')]);
    }

    public function test_create_order_calculates_total_and_bumps_data_version(): void
    {
        $product = Product::factory()->create(['price' => 129990]);
        $versionBefore = app(DataVersion::class)->current();

        StokkiServer::tool(CreateOrderTool::class, [
            'description' => 'Pedido via MCP',
            'customer_id' => Customer::factory()->create()->id,
            'product_id' => $product->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'quantity' => 2,
        ])->assertOk()->assertStructuredContentPath('order.total', 259980);

        $this->assertDatabaseHas('orders', ['description' => 'Pedido via MCP', 'total' => 259980]);
        $this->assertGreaterThan($versionBefore, app(DataVersion::class)->current());
    }

    public function test_create_order_rejects_deleted_carrier(): void
    {
        $carrier = Carrier::factory()->create();
        $carrier->delete();

        StokkiServer::tool(CreateOrderTool::class, [
            'description' => 'Pedido via MCP',
            'customer_id' => Customer::factory()->create()->id,
            'product_id' => Product::factory()->create()->id,
            'carrier_id' => $carrier->id,
            'quantity' => 1,
        ])->assertHasErrors();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_dashboard_summary_returns_totals(): void
    {
        Order::factory()->create(['total' => 1000]);
        Order::factory()->create(['total' => 3000]);

        StokkiServer::tool(GetDashboardSummaryTool::class)
            ->assertOk()
            ->assertStructuredContentPath('orders_count', 2)
            ->assertStructuredContentPath('revenue_total', 4000)
            ->assertStructuredContentPath('average_ticket', 2000);
    }

    public function test_rankings_sort_products_and_customers(): void
    {
        $cheap = Product::factory()->create(['name' => 'Mouse']);
        $expensive = Product::factory()->create(['name' => 'Notebook']);
        Order::factory()->for($cheap)->create(['quantity' => 5, 'total' => 500]);
        Order::factory()->for($expensive)->create(['quantity' => 1, 'total' => 9000]);

        StokkiServer::tool(GetTopProductsTool::class)
            ->assertOk()
            ->assertStructuredContentPath('items.0.name', 'Notebook')
            ->assertStructuredContentPath('total', 2);

        StokkiServer::tool(GetTopProductsTool::class, ['sort' => 'quantity'])
            ->assertStructuredContentPath('items.0.name', 'Mouse');

        StokkiServer::tool(GetTopCustomersTool::class, ['per_page' => 1])
            ->assertOk()
            ->assertStructuredContentCount(1, 'items')
            ->assertStructuredContentPath('last_page', 2);
    }

    public function test_server_is_reachable_over_http(): void
    {
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ])->assertOk()->assertJsonCount(6, 'result.tools');
    }
}

<?php

namespace Tests\Feature\Panel;

use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class OrderPanelTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('pt_BR');
        Redis::del('data_version');
    }

    public function test_it_lists_fifty_orders_per_page_with_a_next_link(): void
    {
        Order::factory()->count(60)->create();

        $response = $this->get(route('orders.index'))->assertOk();

        $this->assertSame(50, substr_count($response->getContent(), '/edit"'));
        $response->assertSee('cursor=', false)->assertSee('Próxima');
    }

    public function test_it_searches_orders_by_customer_name(): void
    {
        Order::factory()->for(Customer::factory()->create(['name' => 'Maria Silva']))->create();
        Order::factory()->for(Customer::factory()->create(['name' => 'João Pereira']))->create();

        $this->get(route('orders.index', ['search' => 'silva']))
            ->assertOk()
            ->assertSee('Maria Silva')
            ->assertDontSee('João Pereira');
    }

    public function test_it_shows_the_total_formatted_in_brl(): void
    {
        Order::factory()->for(Product::factory()->create(['price' => 123456]))->create(['quantity' => 1]);

        $this->get(route('orders.index'))->assertSee('1.234,56');
    }

    public function test_it_renders_the_create_form_with_tom_select(): void
    {
        $this->get(route('orders.create'))
            ->assertOk()
            ->assertSee('tom-select', false)
            ->assertSee('id="customer_id"', false)
            ->assertSee('id="order-total"', false);
    }

    public function test_it_creates_an_order_with_the_computed_total(): void
    {
        $product = Product::factory()->create(['price' => 2500]);

        $this->post(route('orders.store'), [
            'description' => 'Pedido teste',
            'customer_id' => Customer::factory()->create()->id,
            'product_id' => $product->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'quantity' => 3,
            'total' => 1,
        ])->assertRedirect(route('orders.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('orders', ['description' => 'Pedido teste', 'total' => 7500]);
        $this->assertSame(1, app(DataVersion::class)->current());
    }

    public function test_it_returns_validation_errors_and_keeps_old_input(): void
    {
        $this->from(route('orders.create'))
            ->post(route('orders.store'), ['description' => 'Mantida', 'quantity' => 0])
            ->assertRedirect(route('orders.create'))
            ->assertSessionHasErrors(['customer_id', 'product_id', 'carrier_id', 'quantity'])
            ->assertSessionHasInput('description', 'Mantida');

        $this->get(route('orders.create'))->assertSee('Mantida');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_renders_the_edit_form_with_the_current_values(): void
    {
        $order = Order::factory()->for(Customer::factory()->create(['name' => 'Cliente Atual']))->create(['description' => 'Descricao atual']);

        $this->get(route('orders.edit', $order))
            ->assertOk()
            ->assertSee('Cliente Atual')
            ->assertSee('Descricao atual');
    }

    public function test_it_updates_an_order_and_recomputes_the_total(): void
    {
        $order = Order::factory()->create();
        $product = Product::factory()->create(['price' => 1000]);

        $this->put(route('orders.update', $order), [
            'description' => 'Atualizado',
            'customer_id' => $order->customer_id,
            'product_id' => $product->id,
            'carrier_id' => $order->carrier_id,
            'quantity' => 4,
        ])->assertRedirect(route('orders.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'description' => 'Atualizado', 'total' => 4000]);
    }

    public function test_it_deletes_an_order(): void
    {
        $order = Order::factory()->create();

        $this->delete(route('orders.destroy', $order))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }
}

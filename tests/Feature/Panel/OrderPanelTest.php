<?php

namespace Tests\Feature\Panel;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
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

        $this->assertSame(50, substr_count($response->getContent(), 'data-order-id='));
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

    public function test_it_renders_the_form_modal_with_tom_select_and_api_urls(): void
    {
        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee('tom-select', false)
            ->assertSee('id="order-modal"', false)
            ->assertSee('data-bs-target="#order-modal"', false)
            ->assertSee('Novo pedido')
            ->assertSee('id="order-customer"', false)
            ->assertSee('id="order-total"', false)
            ->assertSee(str_replace('/', '\/', route('api.orders.store')), false)
            ->assertSee(str_replace('/', '\/', route('api.orders.update', ['order' => 0])), false)
            ->assertSee(route('api.customers.index'), false)
            ->assertSee(route('api.products.index'), false)
            ->assertSee(route('api.carriers.index'), false);
    }

    public function test_it_renders_an_edit_trigger_per_order(): void
    {
        $order = Order::factory()->create();

        $this->get(route('orders.index'))->assertSee('data-order-id="'.$order->id.'"', false);
    }

    public function test_it_no_longer_exposes_the_create_and_edit_pages(): void
    {
        $order = Order::factory()->create();

        $this->get('/orders/create')->assertStatus(405);
        $this->get("/orders/{$order->id}/edit")->assertNotFound();
        $this->post('/orders', [])->assertStatus(405);
        $this->put("/orders/{$order->id}", [])->assertStatus(405);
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

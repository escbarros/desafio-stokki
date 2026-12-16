<?php

namespace Tests\Feature\Models;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_where_customer_name_returns_orders_of_customers_matching_part_of_the_name(): void
    {
        $maria = Customer::factory()->create(['name' => 'Maria Souza']);
        $mariana = Customer::factory()->create(['name' => 'Mariana Lima']);
        $joao = Customer::factory()->create(['name' => 'João Pereira']);
        $expected = collect([
            Order::factory()->for($maria)->create(),
            Order::factory()->for($mariana)->create(),
        ]);
        Order::factory()->for($joao)->create();

        $found = Order::query()->whereCustomerName('mari')->pluck('id');

        $this->assertEqualsCanonicalizing($expected->pluck('id')->all(), $found->all());
    }

    public function test_where_customer_name_returns_nothing_when_no_customer_matches(): void
    {
        Order::factory()->for(Customer::factory()->create(['name' => 'Maria Souza']))->create();

        $this->assertSame(0, Order::query()->whereCustomerName('Carlos')->count());
    }

    public function test_where_customer_name_filters_orders_by_customer_ids_without_joining_customers(): void
    {
        $customer = Customer::factory()->create(['name' => 'Maria Souza']);

        $sql = Order::query()->whereCustomerName('Maria')->toRawSql();

        $this->assertStringContainsString("\"customer_id\" in ({$customer->id})", $sql);
        $this->assertStringNotContainsString('customers', $sql);
    }
}

<?php

namespace Tests\Feature\Orders;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LookupApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_25_lists_and_searches_customers(): void
    {
        Customer::factory()
            ->count(23)
            ->sequence(fn ($sequence) => ['name' => sprintf('Cliente %02d', $sequence->index)])
            ->create();
        Customer::factory()->create(['name' => 'Ana Souza']);
        Customer::factory()->create(['name' => 'Bruno Souza']);

        $all = $this->getJson('/api/v1/customers');

        $all->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('meta', []);
        $names = $all->json('data.*.name');
        $sorted = $names;
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $names);

        $this->getJson('/api/v1/customers?search=souza')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Ana Souza', 'Bruno Souza']);
    }

    public function test_it_26_searches_products(): void
    {
        Product::factory()->count(3)->create(['name' => 'Mouse']);
        Product::factory()->create(['name' => 'Notebook 15', 'price' => 449900]);

        $response = $this->getJson('/api/v1/products?search=note');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Notebook 15')
            ->assertJsonPath('data.0.price', 449900);
    }
}

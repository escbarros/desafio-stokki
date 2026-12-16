<?php

namespace Tests\Feature\Pagination;

use App\Actions\Orders\ListOrders;
use App\Actions\Pagination\CountListTotal;
use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class ListPaginationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('pt_BR');
        Redis::del('data_version');
        Cache::flush();
    }

    public function test_orders_footer_renders_first_page_state(): void
    {
        Order::factory()->count(120)->create();

        $response = $this->get(route('orders.index'))->assertOk();

        $response->assertSee('Mostrando 50 por página')
            ->assertSee('Página 1 de 3')
            ->assertSee('data-pagination-next', false)
            ->assertSee('Primeira');
        $this->assertStringContainsString('disabled" data-pagination-first', $response->getContent());
        $this->assertStringContainsString('disabled" data-pagination-previous', $response->getContent());
    }

    public function test_carriers_footer_renders_first_page_state(): void
    {
        Carrier::factory()->count(45)->create();

        $response = $this->get(route('carriers.index'))->assertOk();

        $response->assertSee('Mostrando 20 por página')
            ->assertSee('Página 1 de 3')
            ->assertSee('data-pagination-next', false);
        $this->assertStringContainsString('disabled" data-pagination-previous', $response->getContent());
    }

    public function test_orders_next_and_previous_links_carry_cursor_page_and_search(): void
    {
        $customer = Customer::factory()->create(['name' => 'Maria Silva']);
        Order::factory()->count(120)->for($customer)->create();

        $first = $this->get(route('orders.index', ['search' => 'silva']))->assertOk();
        preg_match('/href="([^"]+)"[^>]*data-pagination-next/', $first->getContent(), $next);
        $nextUrl = html_entity_decode($next[1]);

        $this->assertStringContainsString('search=silva', $nextUrl);
        $this->assertStringContainsString('page=2', $nextUrl);
        $this->assertStringContainsString('cursor=', $nextUrl);

        $second = $this->get($nextUrl)->assertOk()->assertSee('Página 2 de 3');
        preg_match('/href="([^"]+)"[^>]*data-pagination-previous/', $second->getContent(), $previous);
        $previousUrl = html_entity_decode($previous[1]);

        $this->assertStringContainsString('page=1', $previousUrl);
        $this->assertStringContainsString('search=silva', $previousUrl);

        $back = $this->get($previousUrl)->assertOk();
        $this->assertSame(
            Order::query()->orderByDesc('id')->limit(50)->pluck('id')->all(),
            collect($this->orderIds($back->getContent()))->all(),
        );
    }

    public function test_first_link_resets_to_page_one_without_cursor(): void
    {
        Order::factory()->count(120)->create();
        $first = $this->get(route('orders.index'));
        preg_match('/href="([^"]+)"[^>]*data-pagination-next/', $first->getContent(), $next);

        $second = $this->get(html_entity_decode($next[1]));
        preg_match('/href="([^"]+)"[^>]*data-pagination-first/', $second->getContent(), $firstLink);

        $this->assertStringNotContainsString('cursor=', $firstLink[1]);
        $this->assertStringNotContainsString('page=', $firstLink[1]);
    }

    public function test_total_is_cached_and_refreshed_when_data_version_changes(): void
    {
        $customer = Customer::factory()->create(['name' => 'Maria Silva']);
        Order::factory()->count(3)->for($customer)->create();
        $action = app(CountListTotal::class);
        $query = fn () => app(ListOrders::class)->query('Silva', null, null);

        $this->assertSame(3, $action->handle('orders', $query(), ['search' => 'Silva']));

        Order::factory()->for($customer)->create();
        $this->assertSame(3, $action->handle('orders', $query(), ['search' => ' silva ']));

        app(DataVersion::class)->increment();

        $this->assertSame(4, $action->handle('orders', $query(), ['search' => 'silva']));
    }

    public function test_api_lists_include_total_estimate_and_per_page(): void
    {
        Order::factory()->count(3)->create();

        $this->getJson('/api/v1/orders?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.total_estimate', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.has_more', true);
        $this->getJson('/api/v1/carriers')
            ->assertOk()
            ->assertJsonPath('meta.total_estimate', Carrier::count())
            ->assertJsonPath('meta.per_page', 50);
    }

    public function test_deleting_a_carrier_refreshes_the_carrier_total(): void
    {
        $carrier = Carrier::factory()->create();
        $this->getJson('/api/v1/carriers')->assertJsonPath('meta.total_estimate', 1);

        $this->deleteJson("/api/v1/carriers/{$carrier->id}")->assertOk();

        $this->getJson('/api/v1/carriers')->assertJsonPath('meta.total_estimate', 0);
    }

    public function test_panel_redirects_back_with_errors_for_invalid_page(): void
    {
        $this->from(route('orders.index'))->get(route('orders.index', ['page' => 0]))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHasErrors('page');
        $this->from(route('carriers.index'))->get(route('carriers.index', ['page' => 'abc']))
            ->assertRedirect(route('carriers.index'))
            ->assertSessionHasErrors('page');
    }

    /**
     * @return array<int, int>
     */
    private function orderIds(string $html): array
    {
        preg_match_all('/data-order-id="?(\d+)/', $html, $matches);

        return array_map('intval', $matches[1]);
    }
}

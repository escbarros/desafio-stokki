<?php

namespace Tests\Feature\Panel;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_page_renders_summary_cards_and_chart_controls(): void
    {
        app()->setLocale('pt_BR');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Pedidos',
                'id="summary-orders-count"',
                'Total vendido',
                'id="summary-revenue-total"',
                'Ticket médio',
                'id="summary-average-ticket"',
            ], false)
            ->assertSee('id="timeseries-chart"', false)
            ->assertSee('id="granularity"', false)
            ->assertSee('value="day"', false)
            ->assertSee('value="week"', false)
            ->assertSee('value="month"', false)
            ->assertSee('id="from"', false)
            ->assertSee('id="to"', false)
            ->assertSee('Atualizar')
            ->assertSee('Todo o período');
    }

    public function test_dashboard_page_renders_period_presets_and_both_rankings(): void
    {
        app()->setLocale('pt_BR');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-preset="7d"', false)
            ->assertSee('data-preset="30d"', false)
            ->assertSee('data-preset="90d"', false)
            ->assertSee('data-preset="12m"', false)
            ->assertSee('data-preset="all"', false)
            ->assertSee('12 meses')
            ->assertSee('id="ranking-products"', false)
            ->assertSee('id="ranking-customers"', false)
            ->assertSee('Produtos mais vendidos')
            ->assertSee('Clientes que mais compraram')
            ->assertSee('data-sort="orders_count"', false)
            ->assertSee('data-sort="quantity"', false)
            ->assertSee('data-sort="revenue"', false)
            ->assertSee('Faturamento')
            ->assertSee('Quantidade')
            ->assertSee('Anterior')
            ->assertSee('Próxima');
    }

    public function test_dashboard_page_loads_chartjs_and_points_to_the_api_endpoints(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('chart.js@4.6.2/dist/chart.umd.min.js', false)
            ->assertSee(json_encode(route('api.dashboard.summary')), false)
            ->assertSee(json_encode(route('api.dashboard.timeseries')), false)
            ->assertSee(json_encode(route('api.dashboard.top_products')), false)
            ->assertSee(json_encode(route('api.dashboard.top_customers')), false);
    }

    public function test_other_panel_pages_do_not_load_chartjs(): void
    {
        $this->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee('chart.umd.min.js', false);
    }

    public function test_dashboard_page_links_the_theme_stylesheet(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('css/stokki.css', false);
    }
}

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
                'id="summary-orders-count"',
                'Pedidos',
                'id="summary-revenue-total"',
                'Total vendido',
                'id="summary-average-ticket"',
                'Ticket médio',
            ], false)
            ->assertSee('id="timeseries-chart"', false)
            ->assertSee('id="granularity"', false)
            ->assertSee('value="day"', false)
            ->assertSee('value="week"', false)
            ->assertSee('value="month"', false)
            ->assertSee('id="from"', false)
            ->assertSee('id="to"', false)
            ->assertSee('Atualizar');
    }

    public function test_dashboard_page_loads_chartjs_and_points_to_the_api_endpoints(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('chart.js@4.6.2/dist/chart.umd.min.js', false)
            ->assertSee(json_encode(route('api.dashboard.summary')), false)
            ->assertSee(json_encode(route('api.dashboard.timeseries')), false);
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

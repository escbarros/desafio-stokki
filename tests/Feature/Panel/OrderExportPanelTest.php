<?php

namespace Tests\Feature\Panel;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class OrderExportPanelTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('pt_BR');
        Redis::del('data_version');
    }

    public function test_it_renders_the_export_button_and_modal_on_the_orders_page(): void
    {
        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Exportar CSV')
            ->assertSee('id="export-modal"', false)
            ->assertSee('name="created_from"', false)
            ->assertSee('name="created_to"', false)
            ->assertSee('Baixar CSV');
    }

    public function test_it_exposes_the_export_api_urls_to_the_page_script(): void
    {
        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee(json_encode(route('api.exports.store')), false)
            ->assertSee(json_encode(route('api.exports.show', ['export' => 0])), false)
            ->assertSee(json_encode(route('api.exports.index', ['per_page' => 5])), false);
    }

    public function test_it_passes_the_export_texts_to_the_page_script(): void
    {
        $this->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Processando')
            ->assertSee('Conclu\u00edda', false);
    }
}

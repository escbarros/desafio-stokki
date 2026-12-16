<?php

namespace Tests\Feature\Panel;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelNavigationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function panelSections(): array
    {
        return [
            'dashboard' => ['dashboard', 'Dashboard'],
            'orders' => ['orders.index', 'Pedidos'],
            'carriers' => ['carriers.index', 'Transportadoras'],
        ];
    }

    #[DataProvider('panelSections')]
    public function test_it_48_panel_section_renders_menu_with_the_three_sections(string $routeName, string $heading): void
    {
        app()->setLocale('pt_BR');

        $response = $this->get(route($routeName));

        $response->assertOk();
        $response->assertSee("<h1>{$heading}</h1>", false);
        $response->assertSeeInOrder([
            'id="adminlte-sidebar-menu"',
            'href="'.route('dashboard').'"',
            'Dashboard',
            'href="'.route('orders.index').'"',
            'Pedidos',
            'href="'.route('carriers.index').'"',
            'Transportadoras',
        ], false);
    }
}

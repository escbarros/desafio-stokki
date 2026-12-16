<?php

namespace Tests\Feature\Panel;

use App\Models\Carrier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CarrierPanelTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('pt_BR');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Transportes Rápido Sul',
            'cnpj' => '11.222.333/0001-81',
            'zip_code' => '01310-100',
            'state' => 'SP',
            'city' => 'São Paulo',
            'neighborhood' => 'Bela Vista',
            'street' => 'Avenida Paulista',
            'number' => '1000',
            'complement' => null,
            ...$overrides,
        ];
    }

    public function test_index_lists_carriers_with_masked_cnpj_and_zip_code(): void
    {
        Carrier::factory()->create(['name' => 'Alfa Log', 'cnpj' => '11222333000181', 'zip_code' => '01310100']);

        $this->get(route('carriers.index'))
            ->assertOk()
            ->assertSee('Alfa Log')
            ->assertSee('11.222.333/0001-81')
            ->assertSee('01310-100');
    }

    public function test_index_filters_by_search(): void
    {
        Carrier::factory()->create(['name' => 'Alfa Log']);
        Carrier::factory()->create(['name' => 'Beta Cargas']);

        $this->get(route('carriers.index', ['search' => 'beta']))
            ->assertOk()
            ->assertSee('Beta Cargas')
            ->assertDontSee('Alfa Log');
    }

    public function test_store_creates_carrier_and_redirects_with_message(): void
    {
        $this->post(route('carriers.store'), $this->payload())
            ->assertRedirect(route('carriers.index'))
            ->assertSessionHas('status', 'Transportadora criada.');

        $this->assertDatabaseHas('carriers', ['cnpj' => '11222333000181', 'zip_code' => '01310100']);
    }

    public function test_store_reactivates_soft_deleted_carrier(): void
    {
        $carrier = Carrier::factory()->create(['cnpj' => '11222333000181']);
        $carrier->delete();

        $this->post(route('carriers.store'), $this->payload(['name' => 'Novo Nome']))
            ->assertRedirect(route('carriers.index'))
            ->assertSessionHas('status', 'Transportadora reativada.');

        $this->assertNotSoftDeleted($carrier);
        $this->assertSame('Novo Nome', $carrier->refresh()->name);
    }

    public function test_store_rejects_invalid_cnpj_keeping_old_input(): void
    {
        $this->from(route('carriers.create'))
            ->post(route('carriers.store'), $this->payload(['cnpj' => '11.222.333/0001-80']))
            ->assertRedirect(route('carriers.create'))
            ->assertSessionHasErrors(['cnpj'])
            ->assertSessionHasInput('name', 'Transportes Rápido Sul');

        $this->assertDatabaseCount('carriers', 0);
    }

    public function test_store_rejects_duplicate_cnpj(): void
    {
        Carrier::factory()->create(['cnpj' => '11222333000181']);

        $this->post(route('carriers.store'), $this->payload())->assertSessionHasErrors(['cnpj']);
    }

    public function test_create_and_edit_forms_render(): void
    {
        $carrier = Carrier::factory()->create(['name' => 'Alfa Log']);

        $this->get(route('carriers.create'))->assertOk()->assertSee('id="zip_code"', false);
        $this->get(route('carriers.edit', $carrier))->assertOk()->assertSee('value="Alfa Log"', false);
    }

    public function test_update_changes_carrier(): void
    {
        $carrier = Carrier::factory()->create();

        $this->put(route('carriers.update', $carrier), $this->payload(['name' => 'Renomeada']))
            ->assertRedirect(route('carriers.index'))
            ->assertSessionHas('status', 'Transportadora atualizada.');

        $this->assertSame('Renomeada', $carrier->refresh()->name);
    }

    public function test_update_keeps_own_cnpj_and_rejects_invalid_cnpj(): void
    {
        $carrier = Carrier::factory()->create(['cnpj' => '11222333000181']);

        $this->put(route('carriers.update', $carrier), $this->payload())->assertSessionHasNoErrors();
        $this->put(route('carriers.update', $carrier), $this->payload(['cnpj' => '123']))->assertSessionHasErrors(['cnpj']);
    }

    public function test_destroy_soft_deletes_carrier(): void
    {
        $carrier = Carrier::factory()->create();

        $this->delete(route('carriers.destroy', $carrier))
            ->assertRedirect(route('carriers.index'))
            ->assertSessionHas('status', 'Transportadora excluída.');

        $this->assertSoftDeleted($carrier);
    }
}

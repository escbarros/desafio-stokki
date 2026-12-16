<?php

namespace Tests\Feature\Carriers;

use App\Jobs\GenerateOrdersCsv;
use App\Models\Carrier;
use App\Models\Export;
use App\Models\Order;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class CarrierApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::del('data_version');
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
            'complement' => 'Sala 12',
            ...$overrides,
        ];
    }

    public function test_it_19_creates_carrier_storing_cnpj_and_zip_code_digits_only(): void
    {
        $response = $this->postJson('/api/v1/carriers', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('message', 'Transportadora criada.')
            ->assertJsonPath('data.cnpj', '11222333000181')
            ->assertJsonPath('data.zip_code', '01310100');
        $this->assertDatabaseHas('carriers', ['id' => $response->json('data.id'), 'cnpj' => '11222333000181', 'zip_code' => '01310100']);
    }

    public function test_it_20_duplicate_cnpj_of_active_carrier_is_rejected(): void
    {
        Carrier::factory()->create(['cnpj' => '11222333000181']);

        $response = $this->postJson('/api/v1/carriers', $this->payload());

        $response->assertUnprocessable()->assertJsonValidationErrorFor('cnpj', 'error.details');
        $this->assertDatabaseCount('carriers', 1);
    }

    public function test_it_21_invalid_cnpj_state_zip_code_and_missing_fields_are_rejected(): void
    {
        $invalid = $this->postJson('/api/v1/carriers', $this->payload(['cnpj' => '11.222.333/0001-82', 'state' => 'XX', 'zip_code' => '0131010']));
        $missing = $this->postJson('/api/v1/carriers', []);
        $withoutComplement = $this->postJson('/api/v1/carriers', $this->payload(['complement' => null]));

        $invalid->assertUnprocessable()
            ->assertJsonValidationErrors(['cnpj', 'state', 'zip_code'], 'error.details');
        $missing->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'cnpj', 'zip_code', 'state', 'city', 'neighborhood', 'street', 'number'], 'error.details')
            ->assertJsonMissingValidationErrors('complement', 'error.details');
        $withoutComplement->assertCreated();
    }

    public function test_it_22_update_keeps_own_cnpj_but_rejects_other_carriers_cnpj(): void
    {
        $a = Carrier::factory()->create();
        $b = Carrier::factory()->create();
        $c = Carrier::factory()->create();
        $c->delete();

        $own = $this->putJson("/api/v1/carriers/{$a->id}", $this->payload(['name' => 'Novo Nome', 'cnpj' => $a->cnpj]));
        $other = $this->putJson("/api/v1/carriers/{$a->id}", $this->payload(['cnpj' => $b->cnpj]));
        $deleted = $this->putJson("/api/v1/carriers/{$a->id}", $this->payload(['cnpj' => $c->cnpj]));

        $own->assertOk()->assertJsonPath('data.name', 'Novo Nome');
        $other->assertUnprocessable()->assertJsonValidationErrorFor('cnpj', 'error.details');
        $deleted->assertUnprocessable()->assertJsonValidationErrorFor('cnpj', 'error.details');
        $this->assertSoftDeleted($c);
    }

    public function test_it_23_delete_is_soft_and_keeps_orders(): void
    {
        $carrier = Carrier::factory()->create();
        $orders = Order::factory()->count(2)->create(['carrier_id' => $carrier->id]);

        $this->deleteJson("/api/v1/carriers/{$carrier->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Transportadora excluída.')
            ->assertJsonPath('data', null);

        $this->assertSoftDeleted($carrier);
        $this->getJson('/api/v1/carriers')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/carriers/{$carrier->id}")->assertNotFound();
        $this->assertSame(2, Order::query()->where('carrier_id', $carrier->id)->count());
        $this->assertSame($carrier->id, $orders->first()->fresh()->carrier->id);
    }

    public function test_it_24_list_paginates_and_searches_by_name_or_cnpj(): void
    {
        Carrier::factory()->count(60)->create();
        Carrier::factory()->create(['name' => 'Zeta Logística', 'cnpj' => '11222333000181']);
        Carrier::factory()->create(['name' => 'Zeta Excluída'])->delete();

        $first = $this->getJson('/api/v1/carriers');
        $byName = $this->getJson('/api/v1/carriers?search=Zeta');
        $byCnpj = $this->getJson('/api/v1/carriers?search='.urlencode('11.222.333/0001-81'));

        $first->assertOk()->assertJsonCount(50, 'data')->assertJsonPath('meta.has_more', true);
        $this->assertNotNull($first->json('meta.next_cursor'));
        $byName->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Zeta Logística');
        $byCnpj->assertJsonCount(1, 'data')->assertJsonPath('data.0.cnpj', '11222333000181');
        $this->getJson('/api/v1/carriers?cursor='.$first->json('meta.next_cursor'))->assertJsonCount(11, 'data');
    }

    public function test_it_50_posting_cnpj_of_deleted_carrier_reactivates_it(): void
    {
        $carrier = Carrier::factory()->create(['cnpj' => '11222333000181', 'name' => 'Nome Antigo']);
        $order = Order::factory()->create(['carrier_id' => $carrier->id]);
        Order::factory()->create(['carrier_id' => $carrier->id]);
        $carrier->delete();

        $response = $this->postJson('/api/v1/carriers', $this->payload(['name' => 'Nome Novo', 'city' => 'Campinas']));

        $response->assertOk()
            ->assertJsonPath('message', 'Transportadora reativada.')
            ->assertJsonPath('data.id', $carrier->id)
            ->assertJsonPath('data.name', 'Nome Novo')
            ->assertJsonPath('data.city', 'Campinas');
        $this->assertDatabaseCount('carriers', 1);
        $this->assertDatabaseHas('carriers', ['id' => $carrier->id, 'deleted_at' => null, 'zip_code' => '01310100']);
        $this->getJson("/api/v1/carriers/{$carrier->id}")->assertOk();
        $this->getJson('/api/v1/carriers')->assertJsonCount(1, 'data');
        $this->assertSame('Nome Novo', $order->fresh()->carrier->name);
    }

    public function test_it_51_edit_and_reactivation_increment_data_version(): void
    {
        $dataVersion = app(DataVersion::class);
        $active = Carrier::factory()->create();
        $deleted = Carrier::factory()->create(['cnpj' => '11222333000181']);
        $deleted->delete();

        $this->postJson('/api/v1/carriers', $this->payload(['cnpj' => '45.723.174/0001-10']))->assertCreated();
        $this->assertSame(0, $dataVersion->current());

        $this->putJson("/api/v1/carriers/{$active->id}", $this->payload(['cnpj' => $active->cnpj]))->assertOk();
        $this->assertSame(1, $dataVersion->current());

        $this->deleteJson("/api/v1/carriers/{$active->id}")->assertOk();
        $this->assertSame(1, $dataVersion->current());

        $this->postJson('/api/v1/carriers', $this->payload())->assertOk();
        $this->assertSame(2, $dataVersion->current());

        $this->postJson('/api/v1/carriers', [])->assertUnprocessable();
        $this->assertSame(2, $dataVersion->current());
    }

    public function test_it_52_editing_carrier_invalidates_completed_export_reuse(): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        $carrier = Carrier::factory()->create();
        $export = Export::factory()->completed()->create(['data_version' => app(DataVersion::class)->current()]);

        $this->putJson("/api/v1/carriers/{$carrier->id}", $this->payload(['cnpj' => $carrier->cnpj]))->assertOk();
        $response = $this->postJson('/api/v1/exports');

        $response->assertAccepted();
        $this->assertNotSame($export->id, $response->json('data.id'));
        $this->assertGreaterThan($export->data_version, Export::query()->findOrFail($response->json('data.id'))->data_version);
        Queue::assertPushed(GenerateOrdersCsv::class);
    }

    public function test_update_without_changes_does_not_increment_data_version(): void
    {
        $carrier = Carrier::factory()->create();

        $this->putJson("/api/v1/carriers/{$carrier->id}", [...$carrier->only(['name', 'cnpj', 'zip_code', 'state', 'city', 'neighborhood', 'street', 'number', 'complement'])])->assertOk();

        $this->assertSame(0, app(DataVersion::class)->current());
    }

    public function test_invalid_cursor_returns_bad_request(): void
    {
        $this->getJson('/api/v1/carriers?cursor=invalid')->assertBadRequest();
    }

    public function test_show_returns_carrier(): void
    {
        $carrier = Carrier::factory()->create();

        $this->getJson("/api/v1/carriers/{$carrier->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Transportadora encontrada.')
            ->assertJsonPath('data.id', $carrier->id);
    }
}

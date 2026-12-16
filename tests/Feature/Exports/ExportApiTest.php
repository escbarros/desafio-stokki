<?php

namespace Tests\Feature\Exports;

use App\Enums\ExportStatus;
use App\Jobs\GenerateOrdersCsv;
use App\Models\Export;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ExportApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::del('data_version');
    }

    public function test_it_35_request_creates_pending_export_and_dispatches_job(): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        $dataVersion = app(DataVersion::class)->increment();

        $response = $this->postJson('/api/v1/exports');

        $response->assertAccepted()
            ->assertJsonPath('message', 'Exportação solicitada.')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.filters', [
                'created_from' => null,
                'created_to' => null,
                'customer_id' => null,
                'customer_name' => null,
                'product_id' => null,
                'product_name' => null,
                'carrier_id' => null,
                'carrier_name' => null,
            ])
            ->assertJsonPath('data.download_url', null);
        $export = Export::sole();
        $this->assertSame($response->json('data.id'), $export->id);
        $this->assertSame($dataVersion, $export->data_version);
        $this->assertSame(ExportStatus::Pending, $export->status);
        Queue::assertPushed(GenerateOrdersCsv::class, 1);
        Queue::assertPushed(GenerateOrdersCsv::class, fn (GenerateOrdersCsv $job): bool => $job->export->is($export));
    }

    public function test_it_36_completed_export_with_same_filters_and_version_is_reused(): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        Storage::fake();
        $export = Export::factory()->completed()->create([
            'created_from' => '2026-11-01',
            'created_to' => '2026-11-30',
            'data_version' => app(DataVersion::class)->increment(),
        ]);

        $response = $this->postJson('/api/v1/exports', ['created_from' => '2026-11-01', 'created_to' => '2026-11-30']);

        $response->assertOk()
            ->assertJsonPath('data.id', $export->id)
            ->assertJsonPath('data.status', 'completed');
        $this->assertNotNull($response->json('data.download_url'));
        $this->assertDatabaseCount('exports', 1);
        Queue::assertNotPushed(GenerateOrdersCsv::class);
    }

    #[TestWith(['pending'])]
    #[TestWith(['processing'])]
    public function test_it_37_running_export_with_same_filters_and_version_is_returned_without_new_job(string $status): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        $export = Export::factory()->create([
            'status' => $status,
            'data_version' => app(DataVersion::class)->increment(),
        ]);

        $this->postJson('/api/v1/exports')
            ->assertOk()
            ->assertJsonPath('data.id', $export->id)
            ->assertJsonPath('data.status', $status)
            ->assertJsonPath('data.download_url', null);
        $this->assertDatabaseCount('exports', 1);
        Queue::assertNotPushed(GenerateOrdersCsv::class);
    }

    public function test_it_38_data_change_invalidates_reuse(): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        $dataVersion = app(DataVersion::class);
        $previous = Export::factory()->completed()->create(['data_version' => $dataVersion->increment()]);
        $dataVersion->increment();

        $response = $this->postJson('/api/v1/exports');

        $response->assertAccepted()->assertJsonPath('data.status', 'pending');
        $export = Export::findOrFail($response->json('data.id'));
        $this->assertNotSame($previous->id, $export->id);
        $this->assertGreaterThan($previous->data_version, $export->data_version);
        Queue::assertPushed(GenerateOrdersCsv::class, fn (GenerateOrdersCsv $job): bool => $job->export->is($export));
    }

    public function test_failed_export_with_same_filters_and_version_is_not_reused(): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        Export::factory()->failed()->create(['data_version' => app(DataVersion::class)->current()]);

        $this->postJson('/api/v1/exports')->assertAccepted();

        $this->assertDatabaseCount('exports', 2);
        Queue::assertPushed(GenerateOrdersCsv::class, 1);
    }

    public function test_export_with_different_filters_is_not_reused(): void
    {
        Queue::fake([GenerateOrdersCsv::class]);
        Export::factory()->completed()->create(['data_version' => app(DataVersion::class)->current()]);

        $this->postJson('/api/v1/exports', ['created_from' => '2026-11-01'])
            ->assertAccepted()
            ->assertJsonPath('data.filters.created_from', '2026-11-01')
            ->assertJsonPath('data.filters.created_to', null);

        Queue::assertPushed(GenerateOrdersCsv::class, 1);
    }

    /**
     * @param  array<string, string>  $payload
     */
    #[TestWith([['created_from' => '2026-11-30', 'created_to' => '2026-11-01'], 'created_to', 'O campo data final deve ser uma data posterior ou igual a data inicial.'])]
    #[TestWith([['created_from' => '2026-13-01'], 'created_from', 'O campo data inicial deve seguir o formato Y-m-d.'])]
    public function test_it_39_invalid_date_range_is_rejected(array $payload, string $field, string $message): void
    {
        Queue::fake([GenerateOrdersCsv::class]);

        $this->postJson('/api/v1/exports', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('error.type', 'validation_error')
            ->assertJsonPath("error.details.{$field}", [$message]);

        $this->assertDatabaseEmpty('exports');
        Queue::assertNotPushed(GenerateOrdersCsv::class);
    }

    public function test_it_43_status_includes_download_url_only_when_completed(): void
    {
        $this->freezeSecond();
        Storage::fake();
        $pending = Export::factory()->create();
        $completed = Export::factory()->completed()->create();
        $expiresAt = now()->addMinutes(15);

        $this->getJson("/api/v1/exports/{$pending->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Exportação encontrada.')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.download_url', null)
            ->assertJsonPath('data.download_expires_at', null);

        $this->getJson("/api/v1/exports/{$completed->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.rows_count', $completed->rows_count)
            ->assertJsonPath('data.download_url', Storage::temporaryUrl((string) $completed->s3_key, $expiresAt))
            ->assertJsonPath('data.download_expires_at', $expiresAt->toIso8601ZuluString())
            ->assertJsonPath('data.finished_at', $completed->finished_at?->toIso8601ZuluString());

        $this->getJson('/api/v1/exports/999999')
            ->assertNotFound()
            ->assertJsonPath('error.type', 'not_found');
    }

    public function test_it_44_lists_exports_newest_first_with_status_filter(): void
    {
        $failed = Export::factory()->failed()->create();
        $firstCompleted = Export::factory()->completed()->create();
        $pending = Export::factory()->create();
        $secondCompleted = Export::factory()->completed()->create();

        $this->getJson('/api/v1/exports')
            ->assertOk()
            ->assertJsonPath('message', 'Exportações listadas.')
            ->assertJsonPath('data.*.id', [$secondCompleted->id, $pending->id, $firstCompleted->id, $failed->id])
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonPath('meta.has_more', false);

        $this->getJson('/api/v1/exports?status=completed')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$secondCompleted->id, $firstCompleted->id]);

        $this->getJson('/api/v1/exports?status=x')
            ->assertUnprocessable()
            ->assertJsonPath('error.details.status', ['O valor selecionado para status é inválido.']);
    }

    public function test_list_paginates_with_cursor(): void
    {
        $exports = Export::factory()->count(3)->create();

        $firstPage = $this->getJson('/api/v1/exports?per_page=2')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$exports[2]->id, $exports[1]->id])
            ->assertJsonPath('meta.has_more', true);

        $this->getJson('/api/v1/exports?per_page=2&cursor='.$firstPage->json('meta.next_cursor'))
            ->assertOk()
            ->assertJsonPath('data.*.id', [$exports[0]->id])
            ->assertJsonPath('meta.has_more', false);
    }

    public function test_list_with_invalid_cursor_returns_400(): void
    {
        $this->getJson('/api/v1/exports?cursor=invalido')
            ->assertBadRequest()
            ->assertJsonPath('error.type', 'bad_request');
    }

    public function test_show_with_non_numeric_id_returns_404(): void
    {
        $this->getJson('/api/v1/exports/abc')->assertNotFound();
    }
}

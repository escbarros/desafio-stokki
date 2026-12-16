<?php

namespace Tests\Feature\Exports;

use App\Enums\ExportStatus;
use App\Jobs\GenerateOrdersCsv;
use App\Models\Export;
use App\Models\Order;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GenerateOrdersCsvTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_40_generates_full_csv_and_completes_export(): void
    {
        Storage::fake();
        Order::factory()->count(2500)->create();
        $export = Export::factory()->create();

        GenerateOrdersCsv::dispatchSync($export);

        $export->refresh();
        $this->assertSame(ExportStatus::Completed, $export->status);
        $this->assertSame(2500, $export->rows_count);
        $this->assertNotNull($export->finished_at);
        $this->assertNotNull($export->s3_key);
        Storage::assertExists($export->s3_key);
        $lines = explode("\r\n", rtrim(Storage::get($export->s3_key), "\r\n"));
        $this->assertCount(2501, $lines);
        $this->assertStringStartsWith("\xEF\xBB\xBFid,description,", $lines[0]);
        $ids = array_map(fn (string $line): int => (int) $line, array_slice($lines, 1));
        $this->assertSame(Order::query()->orderBy('id')->pluck('id')->all(), $ids);
    }

    public function test_it_41_respects_inclusive_date_range(): void
    {
        Storage::fake();
        $outside = ['2026-11-30 23:59:59', '2027-01-01 00:00:00'];
        $inside = ['2026-12-01 00:00:00', '2026-12-15 12:00:00', '2026-12-31 23:59:00'];
        foreach ([...$outside, ...$inside] as $createdAt) {
            Order::factory()->create(['created_at' => $createdAt]);
        }
        $export = Export::factory()->create(['created_from' => '2026-12-01', 'created_to' => '2026-12-31']);

        GenerateOrdersCsv::dispatchSync($export);

        $export->refresh();
        $this->assertSame(3, $export->rows_count);
        $lines = explode("\r\n", rtrim(Storage::get($export->s3_key), "\r\n"));
        $this->assertCount(4, $lines);
        $this->assertStringContainsString('2026-12-01T00:00:00Z', $lines[1]);
        $this->assertStringContainsString('2026-12-15T12:00:00Z', $lines[2]);
        $this->assertStringContainsString('2026-12-31T23:59:00Z', $lines[3]);
    }

    public function test_it_42_storage_failure_marks_export_as_failed(): void
    {
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('writeStream')->andReturn(false);
        Storage::set(config('filesystems.default'), $disk);
        Order::factory()->create();
        $export = Export::factory()->create();

        try {
            GenerateOrdersCsv::dispatchSync($export);
            $this->fail('The job should have thrown.');
        } catch (RuntimeException) {
        }

        $export->refresh();
        $this->assertSame(ExportStatus::Failed, $export->status);
        $this->assertNotEmpty($export->error_message);
        $this->assertNull($export->s3_key);
        $this->assertNotNull($export->finished_at);
    }
}

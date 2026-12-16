<?php

namespace App\Jobs;

use App\Enums\ExportStatus;
use App\Models\Export;
use App\Models\Order;
use App\Support\OrdersCsv;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class GenerateOrdersCsv implements ShouldQueue
{
    use Queueable;

    private const CHUNK_SIZE = 5000;

    public int $tries = 3;

    public int $timeout = 1800;

    public function __construct(public Export $export) {}

    public function handle(OrdersCsv $csv): void
    {
        $this->export->update(['status' => ExportStatus::Processing, 'error_message' => null]);

        $stream = tmpfile();

        if ($stream === false) {
            throw new RuntimeException('Could not create the temporary CSV file.');
        }

        try {
            fwrite($stream, OrdersCsv::BOM.$csv->header());

            $rows = 0;

            foreach ($this->orders()->lazyById(self::CHUNK_SIZE) as $order) {
                fwrite($stream, $csv->row($order));
                $rows++;
            }

            $key = "exports/{$this->export->id}.csv";

            rewind($stream);

            if (! Storage::writeStream($key, $stream)) {
                throw new RuntimeException("Could not write {$key} to the storage disk.");
            }
        } finally {
            fclose($stream);
        }

        $this->export->update([
            'status' => ExportStatus::Completed,
            's3_key' => $key,
            'rows_count' => $rows,
            'finished_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $this->export->update([
            'status' => ExportStatus::Failed,
            'error_message' => $exception->getMessage(),
            'finished_at' => now(),
        ]);
    }

    /**
     * @return Builder<Order>
     */
    private function orders(): Builder
    {
        return Order::query()
            ->with(['customer', 'product', 'carrier'])
            ->when($this->export->customer_id, fn ($query, $id) => $query->where('customer_id', $id))
            ->when($this->export->product_id, fn ($query, $id) => $query->where('product_id', $id))
            ->when($this->export->carrier_id, fn ($query, $id) => $query->where('carrier_id', $id))
            ->when($this->export->created_from, fn ($query, $from) => $query->where('created_at', '>=', $from->startOfDay()))
            ->when($this->export->created_to, fn ($query, $to) => $query->where('created_at', '<', $to->addDay()->startOfDay()));
    }
}

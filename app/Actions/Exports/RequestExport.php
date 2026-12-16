<?php

namespace App\Actions\Exports;

use App\Enums\ExportStatus;
use App\Jobs\GenerateOrdersCsv;
use App\Models\Export;
use App\Support\DataVersion;

class RequestExport
{
    private const FILTERS = ['created_from', 'created_to', 'customer_id', 'product_id', 'carrier_id'];

    public function __construct(private DataVersion $dataVersion) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(array $input): Export
    {
        $filters = [];

        foreach (self::FILTERS as $filter) {
            $filters[$filter] = $input[$filter] ?? null;
        }

        $dataVersion = $this->dataVersion->current();

        $existing = Export::query()
            ->where($filters)
            ->where('data_version', $dataVersion)
            ->whereIn('status', [ExportStatus::Pending, ExportStatus::Processing, ExportStatus::Completed])
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $export = Export::create([
            ...$filters,
            'data_version' => $dataVersion,
            'status' => ExportStatus::Pending,
        ]);

        GenerateOrdersCsv::dispatch($export);

        return $export;
    }
}

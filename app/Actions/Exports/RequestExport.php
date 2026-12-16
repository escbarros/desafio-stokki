<?php

namespace App\Actions\Exports;

use App\Enums\ExportStatus;
use App\Jobs\GenerateOrdersCsv;
use App\Models\Export;
use App\Support\DataVersion;

class RequestExport
{
    public function __construct(private DataVersion $dataVersion) {}

    public function handle(?string $createdFrom, ?string $createdTo): Export
    {
        $dataVersion = $this->dataVersion->current();

        $existing = Export::query()
            ->where('created_from', $createdFrom)
            ->where('created_to', $createdTo)
            ->where('data_version', $dataVersion)
            ->whereIn('status', [ExportStatus::Pending, ExportStatus::Processing, ExportStatus::Completed])
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $export = Export::create([
            'created_from' => $createdFrom,
            'created_to' => $createdTo,
            'data_version' => $dataVersion,
            'status' => ExportStatus::Pending,
        ]);

        GenerateOrdersCsv::dispatch($export);

        return $export;
    }
}

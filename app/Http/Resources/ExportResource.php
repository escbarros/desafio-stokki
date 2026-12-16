<?php

namespace App\Http\Resources;

use App\Enums\ExportStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ExportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $export = $this->resource;

        $downloadExpiresAt = $export->status === ExportStatus::Completed && $export->s3_key !== null
            ? now()->addMinutes(15)
            : null;

        return [
            'id' => $export->id,
            'status' => $export->status,
            'filters' => [
                'created_from' => $export->created_from?->toDateString(),
                'created_to' => $export->created_to?->toDateString(),
            ],
            'rows_count' => $export->rows_count,
            'download_url' => $downloadExpiresAt === null ? null : Storage::temporaryUrl($export->s3_key, $downloadExpiresAt),
            'download_expires_at' => $downloadExpiresAt?->toIso8601ZuluString(),
            'created_at' => $export->created_at?->toIso8601ZuluString(),
            'finished_at' => $export->finished_at?->toIso8601ZuluString(),
        ];
    }
}

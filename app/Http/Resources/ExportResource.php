<?php

namespace App\Http\Resources;

use App\Enums\ExportStatus;
use App\Models\Export;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Export
 */
class ExportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $downloadExpiresAt = $this->status === ExportStatus::Completed && $this->s3_key !== null
            ? now()->addMinutes(15)
            : null;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'filters' => [
                'created_from' => $this->created_from?->toDateString(),
                'created_to' => $this->created_to?->toDateString(),
                'customer_id' => $this->customer_id,
                'customer_name' => $this->customer?->name,
                'product_id' => $this->product_id,
                'product_name' => $this->product?->name,
                'carrier_id' => $this->carrier_id,
                'carrier_name' => $this->carrier?->name,
            ],
            'rows_count' => $this->rows_count,
            'download_url' => $downloadExpiresAt === null ? null : Storage::temporaryUrl($this->s3_key, $downloadExpiresAt),
            'download_expires_at' => $downloadExpiresAt?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'finished_at' => $this->finished_at?->toIso8601ZuluString(),
        ];
    }
}

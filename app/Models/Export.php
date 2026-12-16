<?php

namespace App\Models;

use App\Enums\ExportStatus;
use Database\Factories\ExportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['created_from', 'created_to', 'data_version', 'status', 's3_key', 'rows_count', 'error_message', 'finished_at'])]
class Export extends Model
{
    /** @use HasFactory<ExportFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_from' => 'date',
            'created_to' => 'date',
            'data_version' => 'integer',
            'status' => ExportStatus::class,
            'rows_count' => 'integer',
            'finished_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Actions\Exports;

use App\Enums\ExportStatus;
use App\Models\Export;
use Illuminate\Contracts\Pagination\CursorPaginator;

class ListExports
{
    /**
     * @return CursorPaginator<int, Export>
     */
    public function handle(?ExportStatus $status, int $perPage): CursorPaginator
    {
        return Export::query()
            ->with(['customer', 'product', 'carrier'])
            ->when($status, fn ($query, ExportStatus $status) => $query->where('status', $status))
            ->orderByDesc('id')
            ->cursorPaginate($perPage);
    }
}

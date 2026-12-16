<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Exports\ListExports;
use App\Actions\Exports\RequestExport;
use App\Enums\ExportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exports\IndexExportRequest;
use App\Http\Requests\Exports\StoreExportRequest;
use App\Http\Resources\ExportResource;
use App\Models\Export;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ExportController extends Controller
{
    public function index(IndexExportRequest $request, ListExports $listExports): JsonResponse
    {
        $exports = $listExports->handle(
            $request->enum('status', ExportStatus::class),
            $request->integer('per_page', 50),
        );

        return ApiResponse::paginated($exports, __('exports.messages.listed'), ExportResource::class);
    }

    public function store(StoreExportRequest $request, RequestExport $requestExport): JsonResponse
    {
        $export = $requestExport->handle(
            $request->validated('created_from'),
            $request->validated('created_to'),
        );

        if ($export->wasRecentlyCreated) {
            return ApiResponse::success(new ExportResource($export), __('exports.messages.requested'), 202);
        }

        return ApiResponse::success(new ExportResource($export), __('exports.messages.reused'));
    }

    public function show(Export $export): JsonResponse
    {
        return ApiResponse::success(new ExportResource($export), __('exports.messages.found'));
    }
}

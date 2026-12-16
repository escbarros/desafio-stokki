<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Carriers\CreateCarrier;
use App\Actions\Carriers\DeleteCarrier;
use App\Actions\Carriers\ListCarriers;
use App\Actions\Carriers\UpdateCarrier;
use App\Actions\Pagination\CountListTotal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Carriers\IndexCarrierRequest;
use App\Http\Requests\Carriers\StoreCarrierRequest;
use App\Http\Requests\Carriers\UpdateCarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CarrierController extends Controller
{
    public function index(IndexCarrierRequest $request, ListCarriers $listCarriers, CountListTotal $countListTotal): JsonResponse
    {
        $search = $request->validated('search');

        $carriers = $listCarriers->handle($search, $request->integer('per_page', 50));

        $total = $countListTotal->handle('carriers', $listCarriers->query($search), ['search' => $search]);

        return ApiResponse::paginated($carriers, __('carriers.messages.listed'), CarrierResource::class, $total);
    }

    public function show(Carrier $carrier): JsonResponse
    {
        return ApiResponse::success(new CarrierResource($carrier), __('carriers.messages.found'));
    }

    public function store(StoreCarrierRequest $request, CreateCarrier $createCarrier): JsonResponse
    {
        $carrier = $createCarrier->handle($request->validated());

        if ($carrier->wasRecentlyCreated) {
            return ApiResponse::success(new CarrierResource($carrier), __('carriers.messages.created'), 201);
        }

        return ApiResponse::success(new CarrierResource($carrier), __('carriers.messages.reactivated'));
    }

    public function update(UpdateCarrierRequest $request, Carrier $carrier, UpdateCarrier $updateCarrier): JsonResponse
    {
        $carrier = $updateCarrier->handle($carrier, $request->validated());

        return ApiResponse::success(new CarrierResource($carrier), __('carriers.messages.updated'));
    }

    public function destroy(Carrier $carrier, DeleteCarrier $deleteCarrier): JsonResponse
    {
        $deleteCarrier->handle($carrier);

        return ApiResponse::success(null, __('carriers.messages.deleted'));
    }
}

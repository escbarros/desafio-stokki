<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ZipCodes\ShowZipCodeRequest;
use App\Services\ViaCep\ViaCepClient;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ZipCodeController extends Controller
{
    public function show(ShowZipCodeRequest $request, ViaCepClient $viaCep): JsonResponse
    {
        $lookup = $viaCep->lookup($request->validated('zip_code'));

        if ($lookup === null) {
            return ApiResponse::error(404, __('zip_codes.not_found'), 'not_found');
        }

        return ApiResponse::success(
            $lookup->address->toArray(),
            __('zip_codes.found'),
            meta: ['cached' => $lookup->cached],
        );
    }
}

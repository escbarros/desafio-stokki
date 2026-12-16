<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Dashboard\GetDashboardSummary;
use App\Actions\Dashboard\GetDashboardTimeseries;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ShowTimeseriesRequest;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function summary(GetDashboardSummary $getDashboardSummary): JsonResponse
    {
        $summary = $getDashboardSummary->handle();

        return ApiResponse::success($summary['data'], __('dashboard.summary'), meta: [
            'generated_at' => $summary['generated_at'],
        ]);
    }

    public function timeseries(ShowTimeseriesRequest $request, GetDashboardTimeseries $getDashboardTimeseries): JsonResponse
    {
        $granularity = $request->granularity();
        $from = $request->fromDate();
        $to = $request->toDate();

        return ApiResponse::success($getDashboardTimeseries->handle($granularity, $from, $to), __('dashboard.timeseries'), meta: [
            'granularity' => $granularity->value,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }
}

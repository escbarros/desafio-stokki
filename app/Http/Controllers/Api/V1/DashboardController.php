<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Dashboard\GetDashboardRanking;
use App\Actions\Dashboard\GetDashboardSummary;
use App\Actions\Dashboard\GetDashboardTimeseries;
use App\Actions\Dashboard\GetTopCustomers;
use App\Actions\Dashboard\GetTopProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ShowRankingRequest;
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

    public function topProducts(ShowRankingRequest $request, GetTopProducts $getTopProducts): JsonResponse
    {
        return $this->ranking($request, $getTopProducts, __('dashboard.top_products'));
    }

    public function topCustomers(ShowRankingRequest $request, GetTopCustomers $getTopCustomers): JsonResponse
    {
        return $this->ranking($request, $getTopCustomers, __('dashboard.top_customers'));
    }

    private function ranking(ShowRankingRequest $request, GetDashboardRanking $action, string $message): JsonResponse
    {
        $paginator = $action->handle(
            $request->fromDate(),
            $request->toDate(),
            $request->searchTerm(),
            $request->sortColumn(),
            $request->sortDirection(),
            $request->perPage(),
            $request->pageNumber(),
        );

        return ApiResponse::success($paginator->items(), $message, meta: [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }
}

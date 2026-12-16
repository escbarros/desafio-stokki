<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\IndexCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    public function index(IndexCustomerRequest $request): JsonResponse
    {
        $customers = Customer::query()
            ->when($request->validated('search'), fn ($query, string $search) => $query->whereLike('name', "%{$search}%"))
            ->orderBy('name')
            ->limit(20)
            ->get();

        return ApiResponse::success(CustomerResource::collection($customers), __('orders.messages.customers_listed'));
    }
}

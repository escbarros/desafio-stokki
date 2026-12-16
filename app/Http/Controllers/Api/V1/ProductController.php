<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\IndexProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(IndexProductRequest $request): JsonResponse
    {
        $products = Product::query()
            ->when($request->validated('search'), fn ($query, string $search) => $query->whereLike('name', "%{$search}%"))
            ->orderBy('name')
            ->limit(20)
            ->get();

        return ApiResponse::success(ProductResource::collection($products), __('orders.messages.products_listed'));
    }
}

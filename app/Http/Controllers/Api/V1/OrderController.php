<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\DeleteOrder;
use App\Actions\Orders\ListOrders;
use App\Actions\Orders\UpdateOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\IndexOrderRequest;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Requests\Orders\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function index(IndexOrderRequest $request, ListOrders $listOrders): JsonResponse
    {
        $orders = $listOrders->handle(
            $request->validated('search'),
            $request->integer('customer_id') ?: null,
            $request->integer('carrier_id') ?: null,
            $request->integer('per_page', 50),
        );

        return ApiResponse::paginated($orders, __('orders.messages.listed'), OrderResource::class);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['customer', 'product', 'carrier']);

        return ApiResponse::success(new OrderResource($order), __('orders.messages.found'));
    }

    public function store(StoreOrderRequest $request, CreateOrder $createOrder): JsonResponse
    {
        $order = $createOrder->handle($request->validated())->load(['customer', 'product', 'carrier']);

        return ApiResponse::success(new OrderResource($order), __('orders.messages.created'), 201);
    }

    public function update(UpdateOrderRequest $request, Order $order, UpdateOrder $updateOrder): JsonResponse
    {
        $order = $updateOrder->handle($order, $request->validated())->load(['customer', 'product', 'carrier']);

        return ApiResponse::success(new OrderResource($order), __('orders.messages.updated'));
    }

    public function destroy(Order $order, DeleteOrder $deleteOrder): JsonResponse
    {
        $deleteOrder->handle($order);

        return ApiResponse::success(null, __('orders.messages.deleted'));
    }
}

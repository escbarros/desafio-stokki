<?php

namespace App\Http\Controllers\Web;

use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\DeleteOrder;
use App\Actions\Orders\ListOrders;
use App\Actions\Orders\UpdateOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\IndexOrderPageRequest;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Requests\Orders\UpdateOrderRequest;
use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class OrderController extends Controller
{
    public function index(IndexOrderPageRequest $request, ListOrders $listOrders): View
    {
        $search = $request->validated('search');

        return view('orders.index', [
            'orders' => $listOrders->handle($search, null, null, 50),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('orders.create', $this->selected(new Order));
    }

    public function store(StoreOrderRequest $request, CreateOrder $createOrder): RedirectResponse
    {
        $createOrder->handle($request->validated());

        return redirect()->route('orders.index')->with('success', __('orders.panel.created'));
    }

    public function edit(Order $order): View
    {
        return view('orders.edit', ['order' => $order, ...$this->selected($order)]);
    }

    public function update(UpdateOrderRequest $request, Order $order, UpdateOrder $updateOrder): RedirectResponse
    {
        $updateOrder->handle($order, $request->validated());

        return redirect()->route('orders.index')->with('success', __('orders.panel.updated'));
    }

    public function destroy(Order $order, DeleteOrder $deleteOrder): RedirectResponse
    {
        $deleteOrder->handle($order);

        return redirect()->route('orders.index')->with('success', __('orders.panel.deleted'));
    }

    /**
     * @return array{customer: Customer|null, product: Product|null, carrier: Carrier|null}
     */
    private function selected(Order $order): array
    {
        return [
            'customer' => Customer::query()->find(old('customer_id') ?? $order->customer_id),
            'product' => Product::query()->find(old('product_id') ?? $order->product_id),
            'carrier' => Carrier::query()->find(old('carrier_id') ?? $order->carrier_id),
        ];
    }
}

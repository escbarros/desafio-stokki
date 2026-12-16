<?php

namespace App\Http\Controllers\Web;

use App\Actions\Orders\DeleteOrder;
use App\Actions\Orders\ListOrders;
use App\Actions\Pagination\CountListTotal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\IndexOrderPageRequest;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class OrderController extends Controller
{
    public function index(IndexOrderPageRequest $request, ListOrders $listOrders, CountListTotal $countListTotal): View
    {
        $search = $request->validated('search');

        return view('orders.index', [
            'orders' => $listOrders->handle($search, null, null, 50),
            'search' => $search,
            'page' => $request->integer('page', 1),
            'total' => $countListTotal->handle('orders', $listOrders->query($search, null, null), ['search' => $search]),
        ]);
    }

    public function destroy(Order $order, DeleteOrder $deleteOrder): RedirectResponse
    {
        $deleteOrder->handle($order);

        return redirect()->route('orders.index')->with('success', __('orders.panel.deleted'));
    }
}

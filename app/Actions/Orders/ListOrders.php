<?php

namespace App\Actions\Orders;

use App\Models\Order;
use Illuminate\Contracts\Pagination\CursorPaginator;

class ListOrders
{
    /**
     * @return CursorPaginator<int, Order>
     */
    public function handle(?string $search, ?int $customerId, ?int $carrierId, int $perPage): CursorPaginator
    {
        return Order::query()
            ->with(['customer', 'product', 'carrier'])
            ->when($search, fn ($query, string $search) => $query->whereCustomerName($search))
            ->when($customerId, fn ($query, int $customerId) => $query->where('customer_id', $customerId))
            ->when($carrierId, fn ($query, int $carrierId) => $query->where('carrier_id', $carrierId))
            ->orderByDesc('id')
            ->cursorPaginate($perPage);
    }
}

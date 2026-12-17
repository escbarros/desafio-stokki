<?php

namespace App\Actions\Orders;

use App\Models\Order;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;

class ListOrders
{
    /**
     * @return CursorPaginator<int, Order>
     */
    public function handle(?string $search, ?int $customerId, ?int $carrierId, int $perPage, ?Cursor $cursor = null): CursorPaginator
    {
        return $this->query($search, $customerId, $carrierId)
            ->with(['customer', 'product', 'carrier'])
            ->orderByDesc('id')
            ->cursorPaginate($perPage, cursor: $cursor);
    }

    /**
     * @return Builder<Order>
     */
    public function query(?string $search, ?int $customerId, ?int $carrierId): Builder
    {
        return Order::query()
            ->when($search, fn ($query, string $search) => $query->whereCustomerName($search))
            ->when($customerId, fn ($query, int $customerId) => $query->where('customer_id', $customerId))
            ->when($carrierId, fn ($query, int $carrierId) => $query->where('carrier_id', $carrierId));
    }
}

<?php

namespace App\Mcp\Tools;

use App\Actions\Orders\ListOrders;
use App\Actions\Pagination\CountListTotal;
use App\Http\Requests\Orders\IndexOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Pagination\Cursor;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('search-orders')]
#[Description('Lists orders from newest to oldest, optionally filtered by customer name, customer id or carrier id. Returns a next_cursor to fetch the following page and the total number of matching orders.')]
class SearchOrdersTool extends Tool
{
    public function handle(Request $request, ListOrders $listOrders, CountListTotal $countListTotal): Response|ResponseFactory
    {
        $indexRequest = new IndexOrderRequest;
        $validated = $request->validate($indexRequest->rules(), attributes: $indexRequest->attributes());

        $cursor = null;

        if (filled($validated['cursor'] ?? null)) {
            $cursor = Cursor::fromEncoded($validated['cursor']);

            if ($cursor === null || ! array_key_exists('id', $cursor->toArray())) {
                return Response::error(__('api.errors.bad_request'));
            }
        }

        $search = $validated['search'] ?? null;
        $customerId = $validated['customer_id'] ?? null;
        $carrierId = $validated['carrier_id'] ?? null;

        $orders = $listOrders->handle($search, $customerId, $carrierId, $validated['per_page'] ?? 50, $cursor);

        $total = $countListTotal->handle('orders', $listOrders->query($search, $customerId, $carrierId), [
            'search' => $search,
            'customer_id' => $customerId,
            'carrier_id' => $carrierId,
        ]);

        return Response::structured([
            'orders' => OrderResource::collection($orders->items())->resolve(),
            'next_cursor' => $orders->nextCursor()?->encode(),
            'total' => $total,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of the customer name, at least 2 characters.'),
            'customer_id' => $schema->integer()->description('Only orders of this customer.'),
            'carrier_id' => $schema->integer()->description('Only orders shipped by this carrier.'),
            'per_page' => $schema->integer()->min(1)->max(100)->default(50)->description('Orders per page.'),
            'cursor' => $schema->string()->description('The next_cursor returned by the previous call.'),
        ];
    }
}

<?php

namespace App\Mcp\Tools;

use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('get-order')]
#[Description('Returns one order by id, with customer, product, carrier, quantity and total.')]
class GetOrderTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate(['id' => ['required', 'integer', 'min:1']]);

        $order = Order::query()->with(['customer', 'product', 'carrier'])->find($validated['id']);

        if ($order === null) {
            return Response::error(__('api.errors.not_found'));
        }

        return Response::structured(['order' => (new OrderResource($order))->resolve()]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Order id.')->required(),
        ];
    }
}

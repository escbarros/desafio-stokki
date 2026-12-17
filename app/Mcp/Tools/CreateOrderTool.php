<?php

namespace App\Mcp\Tools;

use App\Actions\Orders\CreateOrder;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('create-order')]
#[Description('Creates an order. The total is calculated from the product price and the quantity. Use search-orders or the panel to find customer, product and carrier ids.')]
class CreateOrderTool extends Tool
{
    public function handle(Request $request, CreateOrder $createOrder): ResponseFactory
    {
        $storeRequest = new StoreOrderRequest;

        /** @var array{description: string, customer_id: int, product_id: int, carrier_id: int, quantity: int} $validated */
        $validated = $request->validate($storeRequest->rules(), attributes: $storeRequest->attributes());

        $order = $createOrder->handle($validated)->load(['customer', 'product', 'carrier']);

        return Response::structured(['order' => (new OrderResource($order))->resolve()]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'description' => $schema->string()->max(255)->description('Order description.')->required(),
            'customer_id' => $schema->integer()->description('Customer id.')->required(),
            'product_id' => $schema->integer()->description('Product id.')->required(),
            'carrier_id' => $schema->integer()->description('Carrier id; must not be deleted.')->required(),
            'quantity' => $schema->integer()->min(1)->max(9999)->description('Units ordered.')->required(),
        ];
    }
}

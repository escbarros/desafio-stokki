<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\Product;
use App\Support\DataVersion;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    public function __construct(
        private CalculateOrderTotal $calculateTotal,
        private DataVersion $dataVersion,
    ) {}

    /**
     * @param  array{description: string, customer_id: int, product_id: int, carrier_id: int, quantity: int}  $data
     */
    public function handle(array $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            $product = Product::query()->findOrFail($data['product_id']);

            $order = Order::query()->create([
                ...$data,
                'total' => $this->calculateTotal->handle($product, $data['quantity']),
            ]);

            $this->dataVersion->increment();

            return $order;
        });
    }
}

<?php

namespace App\Actions\Orders;

use App\Models\Product;

class CalculateOrderTotal
{
    public function handle(Product $product, int $quantity): int
    {
        return $product->price * $quantity;
    }
}

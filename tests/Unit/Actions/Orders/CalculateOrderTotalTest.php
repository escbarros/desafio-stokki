<?php

namespace Tests\Unit\Actions\Orders;

use App\Actions\Orders\CalculateOrderTotal;
use App\Models\Product;
use PHPUnit\Framework\TestCase;

class CalculateOrderTotalTest extends TestCase
{
    public function test_ut_01_total_is_product_price_times_quantity(): void
    {
        $product = new Product(['price' => 449900]);

        $this->assertSame(899800, (new CalculateOrderTotal)->handle($product, 2));
    }

    public function test_ut_02_total_keeps_integer_precision_for_high_values(): void
    {
        $product = new Product(['price' => 99999999]);

        $this->assertSame(999899990001, (new CalculateOrderTotal)->handle($product, 9999));
    }
}

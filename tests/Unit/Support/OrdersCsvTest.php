<?php

namespace Tests\Unit\Support;

use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\OrdersCsv;
use Tests\TestCase;

class OrdersCsvTest extends TestCase
{
    public function test_ut_12_row_escapes_comma_quotes_and_line_break(): void
    {
        $order = $this->order(['description' => "Mouse \"gamer\", preto\nsem fio"]);

        $this->assertStringContainsString("1050,\"Mouse \"\"gamer\"\", preto\nsem fio\",Maria Souza,", (new OrdersCsv)->row($order));
    }

    public function test_ut_13_has_bom_header_and_columns_in_order_with_cents_and_deleted_carrier(): void
    {
        $order = $this->order();
        $order->carrier->deleted_at = '2026-12-01 10:00:00';

        $csv = new OrdersCsv;

        $this->assertSame("\xEF\xBB\xBF", OrdersCsv::BOM);
        $this->assertSame(
            "id,description,customer_name,product_name,product_price,quantity,total,carrier_name,carrier_cnpj,created_at\r\n",
            $csv->header(),
        );
        $this->assertSame(
            "1050,Notebook financeiro,Maria Souza,Notebook 15,449900,2,899800,Transportes Rápido Sul,12345678000190,2026-12-15T21:30:00Z\r\n",
            $csv->row($order),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function order(array $attributes = []): Order
    {
        $order = (new Order)->forceFill([
            'id' => 1050,
            'description' => 'Notebook financeiro',
            'quantity' => 2,
            'total' => 899800,
            'created_at' => '2026-12-15 21:30:00',
            ...$attributes,
        ]);

        return $order
            ->setRelation('customer', (new Customer)->forceFill(['name' => 'Maria Souza']))
            ->setRelation('product', (new Product)->forceFill(['name' => 'Notebook 15', 'price' => 449900]))
            ->setRelation('carrier', (new Carrier)->forceFill(['name' => 'Transportes Rápido Sul', 'cnpj' => '12345678000190']));
    }
}

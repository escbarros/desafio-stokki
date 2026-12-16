<?php

namespace App\Support;

use App\Models\Order;

class OrdersCsv
{
    private const COLUMNS = [
        'id',
        'description',
        'customer_name',
        'product_name',
        'product_price',
        'quantity',
        'total',
        'carrier_name',
        'carrier_cnpj',
        'created_at',
    ];

    public const BOM = "\xEF\xBB\xBF";

    public function header(): string
    {
        return $this->line(self::COLUMNS);
    }

    public function row(Order $order): string
    {
        return $this->line([
            $order->id,
            $order->description,
            $order->customer->name,
            $order->product->name,
            $order->product->price,
            $order->quantity,
            $order->total,
            $order->carrier->name,
            $order->carrier->cnpj,
            $order->created_at?->utc()->format('Y-m-d\TH:i:s\Z'),
        ]);
    }

    /**
     * @param  array<int, int|string|null>  $fields
     */
    private function line(array $fields): string
    {
        return implode(',', array_map($this->field(...), $fields))."\r\n";
    }

    private function field(int|string|null $value): string
    {
        $value = (string) $value;

        if (! str_contains($value, ',') && ! str_contains($value, '"') && ! str_contains($value, "\n") && ! str_contains($value, "\r")) {
            return $value;
        }

        return '"'.str_replace('"', '""', $value).'"';
    }
}

<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Support\DataVersion;
use Illuminate\Support\Facades\DB;

class DeleteOrder
{
    public function __construct(private DataVersion $dataVersion) {}

    public function handle(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order->delete();
            $this->dataVersion->increment();
        });
    }
}

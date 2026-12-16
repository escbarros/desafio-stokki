<?php

namespace App\Actions\Carriers;

use App\Actions\Pagination\CountListTotal;
use App\Models\Carrier;

class DeleteCarrier
{
    public function __construct(private CountListTotal $countListTotal) {}

    public function handle(Carrier $carrier): void
    {
        $carrier->delete();
        $this->countListTotal->forget('carriers');
    }
}

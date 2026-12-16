<?php

namespace App\Actions\Carriers;

use App\Models\Carrier;

class DeleteCarrier
{
    public function handle(Carrier $carrier): void
    {
        $carrier->delete();
    }
}

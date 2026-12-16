<?php

namespace App\Actions\Carriers;

use App\Models\Carrier;
use App\Support\DataVersion;
use Illuminate\Support\Facades\DB;

class UpdateCarrier
{
    public function __construct(private DataVersion $dataVersion) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Carrier $carrier, array $data): Carrier
    {
        return DB::transaction(function () use ($carrier, $data): Carrier {
            $carrier->fill($data);

            if (! $carrier->isDirty()) {
                return $carrier;
            }

            $carrier->save();
            $this->dataVersion->increment();

            return $carrier;
        });
    }
}

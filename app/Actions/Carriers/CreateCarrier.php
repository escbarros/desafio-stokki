<?php

namespace App\Actions\Carriers;

use App\Models\Carrier;
use App\Support\DataVersion;
use Illuminate\Support\Facades\DB;

class CreateCarrier
{
    public function __construct(private DataVersion $dataVersion) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Carrier
    {
        return DB::transaction(function () use ($data): Carrier {
            $carrier = Carrier::withTrashed()->where('cnpj', $data['cnpj'])->first();

            if ($carrier === null) {
                return Carrier::create($data);
            }

            $carrier->restore();
            $carrier->update($data);
            $this->dataVersion->increment();

            return $carrier;
        });
    }
}

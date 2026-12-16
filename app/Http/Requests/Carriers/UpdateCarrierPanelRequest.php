<?php

namespace App\Http\Requests\Carriers;

use App\Models\Carrier;
use Illuminate\Validation\Rule;

class UpdateCarrierPanelRequest extends CarrierRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Carrier $carrier */
        $carrier = $this->route('carrier');

        $rules = $this->fieldRules();
        $rules['cnpj'][] = Rule::unique('carriers', 'cnpj')->ignore($carrier->id);

        return $rules;
    }
}

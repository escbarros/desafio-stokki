<?php

namespace App\Http\Requests\Carriers;

use Illuminate\Validation\Rule;

class StoreCarrierPanelRequest extends CarrierRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = $this->fieldRules();
        $rules['cnpj'][] = Rule::unique('carriers', 'cnpj')->whereNull('deleted_at');

        return $rules;
    }
}

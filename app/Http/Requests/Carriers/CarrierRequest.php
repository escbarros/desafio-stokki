<?php

namespace App\Http\Requests\Carriers;

use App\Rules\BrazilianState;
use App\Rules\Cnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

abstract class CarrierRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function fieldRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cnpj' => ['required', 'string', new Cnpj],
            'zip_code' => ['required', 'string', 'digits:8'],
            'state' => ['required', 'string', new BrazilianState],
            'city' => ['required', 'string', 'max:255'],
            'neighborhood' => ['required', 'string', 'max:255'],
            'street' => ['required', 'string', 'max:255'],
            'number' => ['required', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return __('carriers.attributes');
    }

    protected function prepareForValidation(): void
    {
        foreach (['cnpj', 'zip_code'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => Str::numbers($value)]);
            }
        }
    }
}

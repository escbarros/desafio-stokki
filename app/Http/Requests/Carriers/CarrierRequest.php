<?php

namespace App\Http\Requests\Carriers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

abstract class CarrierRequest extends FormRequest
{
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

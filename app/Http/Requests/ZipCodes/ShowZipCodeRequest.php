<?php

namespace App\Http\Requests\ZipCodes;

use Illuminate\Foundation\Http\FormRequest;

class ShowZipCodeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'zip_code' => str_replace('-', '', (string) $this->route('zip_code')),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'zip_code' => ['required', 'string', 'digits:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'zip_code' => 'CEP',
        ];
    }
}

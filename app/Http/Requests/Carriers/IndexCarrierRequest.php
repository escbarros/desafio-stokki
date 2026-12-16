<?php

namespace App\Http\Requests\Carriers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Pagination\Cursor;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class IndexCarrierRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'cursor' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return __('carriers.attributes');
    }

    protected function passedValidation(): void
    {
        if (! $this->filled('cursor')) {
            return;
        }

        $cursor = Cursor::fromEncoded($this->string('cursor')->toString());

        if ($cursor === null || ! array_key_exists('id', $cursor->toArray())) {
            throw new BadRequestHttpException;
        }
    }
}

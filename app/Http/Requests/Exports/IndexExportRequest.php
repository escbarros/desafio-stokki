<?php

namespace App\Http\Requests\Exports;

use App\Enums\ExportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Pagination\Cursor;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class IndexExportRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string|Enum>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(ExportStatus::class)],
            'cursor' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('exports.attributes.status'),
            'cursor' => __('exports.attributes.cursor'),
            'per_page' => __('exports.attributes.per_page'),
        ];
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

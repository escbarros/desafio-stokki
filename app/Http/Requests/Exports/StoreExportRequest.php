<?php

namespace App\Http\Requests\Exports;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExportRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'created_from' => ['nullable', 'date_format:Y-m-d'],
            'created_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:created_from'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'carrier_id' => ['nullable', 'integer', Rule::exists('carriers', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'created_from' => __('exports.attributes.created_from'),
            'created_to' => __('exports.attributes.created_to'),
            'customer_id' => __('exports.attributes.customer_id'),
            'product_id' => __('exports.attributes.product_id'),
            'carrier_id' => __('exports.attributes.carrier_id'),
        ];
    }
}

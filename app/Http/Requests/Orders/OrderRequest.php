<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class OrderRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'carrier_id' => ['required', 'integer', Rule::exists('carriers', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'description' => __('orders.attributes.description'),
            'customer_id' => __('orders.attributes.customer_id'),
            'product_id' => __('orders.attributes.product_id'),
            'carrier_id' => __('orders.attributes.carrier_id'),
            'quantity' => __('orders.attributes.quantity'),
        ];
    }
}

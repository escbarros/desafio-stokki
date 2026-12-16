<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Pagination\Cursor;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class IndexOrderRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'min:2', 'max:255'],
            'customer_id' => ['nullable', 'integer'],
            'carrier_id' => ['nullable', 'integer'],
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
            'search' => __('orders.attributes.search'),
            'customer_id' => __('orders.attributes.customer_id'),
            'carrier_id' => __('orders.attributes.carrier_id'),
            'cursor' => __('orders.attributes.cursor'),
            'per_page' => __('orders.attributes.per_page'),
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

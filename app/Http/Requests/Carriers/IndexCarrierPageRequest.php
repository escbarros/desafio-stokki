<?php

namespace App\Http\Requests\Carriers;

class IndexCarrierPageRequest extends IndexCarrierRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'page' => __('pagination.page'),
        ];
    }
}

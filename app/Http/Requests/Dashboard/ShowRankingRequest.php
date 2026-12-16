<?php

namespace App\Http\Requests\Dashboard;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShowRankingRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'min:2', 'max:100'],
            'sort' => ['nullable', Rule::in(['orders_count', 'quantity', 'revenue'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'from' => 'data inicial',
            'to' => 'data final',
            'search' => 'busca',
            'sort' => 'ordenação',
            'direction' => 'direção',
            'per_page' => 'itens por página',
            'page' => 'página',
        ];
    }

    public function fromDate(): ?CarbonImmutable
    {
        return $this->filled('from') ? CarbonImmutable::parse($this->string('from')->toString(), 'UTC') : null;
    }

    public function toDate(): ?CarbonImmutable
    {
        return $this->filled('to') ? CarbonImmutable::parse($this->string('to')->toString(), 'UTC') : null;
    }

    public function searchTerm(): ?string
    {
        return $this->filled('search') ? $this->string('search')->trim()->toString() : null;
    }

    public function sortColumn(): string
    {
        return $this->string('sort', 'revenue')->toString();
    }

    public function sortDirection(): string
    {
        return $this->string('direction', 'desc')->toString();
    }

    public function perPage(): int
    {
        return $this->integer('per_page', 10);
    }

    public function pageNumber(): int
    {
        return $this->integer('page', 1);
    }
}

<?php

namespace App\Http\Requests\Dashboard;

use App\Enums\TimeseriesGranularity;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ShowTimeseriesRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'granularity' => ['required', Rule::enum(TimeseriesGranularity::class)],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['granularity', 'from', 'to'])) {
                    return;
                }

                if ($this->toDate()->gt($this->granularity()->latestEnd($this->fromDate()))) {
                    $validator->errors()->add('to', __("dashboard.validation.max_range.{$this->granularity()->value}"));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'granularity' => 'granularidade',
            'from' => 'data inicial',
            'to' => 'data final',
        ];
    }

    public function granularity(): TimeseriesGranularity
    {
        return TimeseriesGranularity::from($this->string('granularity')->toString());
    }

    public function fromDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('from')->toString(), 'UTC');
    }

    public function toDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('to')->toString(), 'UTC');
    }
}

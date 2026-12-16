<?php

namespace App\Actions\Pagination;

use App\Support\DataVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class CountListTotal
{
    public function __construct(private DataVersion $dataVersion) {}

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, mixed>  $filters
     */
    public function handle(string $scope, Builder $query, array $filters = []): int
    {
        $key = sprintf('list_total:%s:%d:%s', $scope, $this->dataVersion->current(), $this->fingerprint($filters));

        return (int) Cache::tags([$this->tag($scope)])
            ->remember($key, now()->addHour(), fn (): int => $query->toBase()->count());
    }

    public function forget(string $scope): void
    {
        Cache::tags([$this->tag($scope)])->flush();
    }

    private function tag(string $scope): string
    {
        return 'list_total:'.$scope;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function fingerprint(array $filters): string
    {
        $normalized = collect($filters)
            ->filter(fn (mixed $value): bool => $value !== null && $value !== '')
            ->map(fn (mixed $value): mixed => is_string($value) ? mb_strtolower(trim($value)) : $value)
            ->sortKeys()
            ->all();

        return md5(json_encode($normalized, JSON_THROW_ON_ERROR));
    }
}

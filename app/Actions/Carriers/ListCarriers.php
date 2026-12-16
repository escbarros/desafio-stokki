<?php

namespace App\Actions\Carriers;

use App\Models\Carrier;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ListCarriers
{
    /**
     * @return CursorPaginator<int, Carrier>
     */
    public function handle(?string $search, int $perPage): CursorPaginator
    {
        return $this->query($search)
            ->orderByDesc('id')
            ->cursorPaginate($perPage);
    }

    /**
     * @return Builder<Carrier>
     */
    public function query(?string $search): Builder
    {
        return Carrier::query()
            ->when($search, fn (Builder $query, string $search) => $this->search($query, $search));
    }

    /**
     * @param  Builder<Carrier>  $query
     * @return Builder<Carrier>
     */
    private function search(Builder $query, string $search): Builder
    {
        $digits = Str::numbers($search);

        return $query->where(function (Builder $query) use ($search, $digits): void {
            $query->where('name', 'ilike', '%'.addcslashes($search, '%_\\').'%');

            if ($digits !== '') {
                $query->orWhere('cnpj', 'like', $digits.'%');
            }
        });
    }
}

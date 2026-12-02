<?php

declare(strict_types=1);

namespace App\Services\DataTable;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class PaginationService
{
    /** @var list<int> */
    private const array ALLOWED = [10, 25, 50, 100];

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(Builder $query, mixed $perPage): LengthAwarePaginator
    {
        $perPage = (int) $perPage;
        $perPage = in_array($perPage, self::ALLOWED, true) ? $perPage : 10;

        return $query->paginate($perPage)->withQueryString();
    }
}

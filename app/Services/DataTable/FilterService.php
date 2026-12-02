<?php

declare(strict_types=1);

namespace App\Services\DataTable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class FilterService
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(Builder $query, string $column, mixed $value): Builder
    {
        if ($value === null || $value === '') {
            return $query;
        }

        return $query->where($column, $value);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyDateRange(Builder $query, string $column, ?string $start, ?string $end): Builder
    {
        return $query
            ->when($start !== null && $start !== '', fn (Builder $query): Builder => $query->whereDate($column, '>=', $start))
            ->when($end !== null && $end !== '', fn (Builder $query): Builder => $query->whereDate($column, '<=', $end));
    }
}

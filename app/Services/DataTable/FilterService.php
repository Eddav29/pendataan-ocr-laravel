<?php

declare(strict_types=1);

namespace App\Services\DataTable;

use Illuminate\Database\Eloquent\Builder;

final class FilterService
{
    public function apply(Builder $query, string $column, mixed $value): Builder
    {
        if ($value === null || $value === '') {
            return $query;
        }

        return $query->where($column, $value);
    }

    public function applyDateRange(Builder $query, string $column, ?string $start, ?string $end): Builder
    {
        return $query
            ->when($start !== null && $start !== '', fn (Builder $query): Builder => $query->whereDate($column, '>=', $start))
            ->when($end !== null && $end !== '', fn (Builder $query): Builder => $query->whereDate($column, '<=', $end));
    }
}

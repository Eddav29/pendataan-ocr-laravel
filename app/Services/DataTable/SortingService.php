<?php

declare(strict_types=1);

namespace App\Services\DataTable;

use Illuminate\Database\Eloquent\Builder;

final class SortingService
{
    /**
     * @param  array<string, string>  $allowed
     */
    public function apply(Builder $query, ?string $sort, ?string $direction, array $allowed, string $default): Builder
    {
        $column = $allowed[$sort ?? ''] ?? $default;
        $direction = strtolower((string) $direction) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($column, $direction);
    }
}

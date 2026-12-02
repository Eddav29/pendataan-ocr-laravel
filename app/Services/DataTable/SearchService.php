<?php

declare(strict_types=1);

namespace App\Services\DataTable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class SearchService
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns
     * @param  array<string, list<string>>  $relations
     * @return Builder<TModel>
     */
    public function apply(Builder $query, ?string $term, array $columns, array $relations = []): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term, $columns, $relations): void {
            foreach ($columns as $column) {
                $query->orWhere($column, 'like', "%{$term}%");
            }

            foreach ($relations as $relation => $relationColumns) {
                $query->orWhereHas($relation, function (Builder $query) use ($term, $relationColumns): void {
                    $query->where(function (Builder $query) use ($term, $relationColumns): void {
                        foreach ($relationColumns as $column) {
                            $query->orWhere($column, 'like', "%{$term}%");
                        }
                    });
                });
            }
        });
    }
}

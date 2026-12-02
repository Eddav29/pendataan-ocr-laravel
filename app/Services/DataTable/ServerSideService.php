<?php

declare(strict_types=1);

namespace App\Services\DataTable;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

final class ServerSideService
{
    /**
     * @template TModel of Model
     *
     * @param  Closure(array<string, mixed>): array{total: Builder<TModel>, filtered: Builder<TModel>}  $queryFactory
     * @param  Closure(TModel, int): array<string, mixed>  $row
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function respond(FormRequest $request, Closure $queryFactory, Closure $row): array
    {
        $filters = $request->validated();
        $queries = $queryFactory($filters);
        $query = $queries['filtered'];
        $total = (clone $queries['total'])->toBase()->getCountForPagination();
        $filtered = (clone $query)->toBase()->getCountForPagination();
        $start = (int) ($filters['start'] ?? 0);
        $length = (int) ($filters['length'] ?? 10);
        $page = intdiv(max(0, $start), $length) + 1;
        /** @var Collection<int, TModel> $items */
        $items = $query->forPage($page, $length)->get();

        return [
            'draw' => (int) ($filters['draw'] ?? 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $items->values()->map(fn ($item, int $index): array => $row($item, $start + $index + 1))->all(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Services\DataTable;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class ServerSideService
{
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
        $items = $query->forPage($page, $length)->get();

        return [
            'draw' => (int) ($filters['draw'] ?? 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $items->values()->map(fn ($item, int $index): array => $row($item, $start + $index + 1))->all(),
        ];
    }
}

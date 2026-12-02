<?php

declare(strict_types=1);

namespace App\Services\DataTable;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportService
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $headers
     * @param  Closure(TModel): list<mixed>  $row
     */
    public function csv(Builder $query, array $headers, Closure $row, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $headers, $row): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, $headers);
            $query->chunkById(500, function (Collection $items) use ($handle, $row): void {
                foreach ($items as $item) {
                    fputcsv($handle, $row($item));
                }
            }, 'id_penduduk');

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

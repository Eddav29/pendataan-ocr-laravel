<?php

declare(strict_types=1);

namespace App\Services\DataTable\Query;

use App\Models\KartuKeluarga;
use App\Services\DataTable\FilterService;
use App\Services\DataTable\SearchService;
use App\Services\DataTable\SortingService;
use Illuminate\Database\Eloquent\Builder;

final class KartuKeluargaQuery
{
    public function __construct(
        private readonly SearchService $search,
        private readonly FilterService $filter,
        private readonly SortingService $sorting,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: Builder<KartuKeluarga>, filtered: Builder<KartuKeluarga>}
     */
    public function queries(array $filters): array
    {
        $total = $this->base();
        $filtered = $this->base();
        $term = $filters['search']['value'] ?? '';
        $this->applyFilters($filtered, $filters, is_string($term) ? $term : '');

        return ['total' => $total, 'filtered' => $this->sorting->apply(
            $filtered,
            $filters['sort'] ?? null,
            $filters['direction'] ?? null,
            ['nomor_kk' => 'nomor_kk', 'jumlah_anggota' => 'anggota_count', 'tanggal_pendataan' => 'updated_at'],
            'updated_at',
        )->orderBy('id_kk', 'desc')];
    }

    /** @return Builder<KartuKeluarga> */
    private function base(): Builder
    {
        return KartuKeluarga::query()
            ->select(['id_kk', 'nomor_kk', 'id_wilayah', 'created_at', 'updated_at'])
            ->with(['wilayah:id_wilayah,nama_jalan,nomor_rumah,blok,rt,rw', 'kepalaKeluarga:id_penduduk,id_kk,nama_lengkap'])
            ->withCount('anggota');
    }

    /**
     * @param  Builder<KartuKeluarga>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters, string $term): void
    {
        $this->search->apply($query, $term, ['nomor_kk'], [
            'kepalaKeluarga' => ['nama_lengkap'],
            'anggota' => ['nama_lengkap'],
        ]);
        $this->filter->apply($query, 'id_wilayah', $filters['wilayah'] ?? null);
        if (($filters['anggota_min'] ?? '') !== '') {
            $query->has('anggota', '>=', (int) $filters['anggota_min']);
        }
        if (($filters['anggota_max'] ?? '') !== '') {
            $query->has('anggota', '<=', (int) $filters['anggota_max']);
        }
        $this->filter->applyDateRange($query, 'created_at', $filters['tanggal_mulai'] ?? null, $filters['tanggal_akhir'] ?? null);
    }
}

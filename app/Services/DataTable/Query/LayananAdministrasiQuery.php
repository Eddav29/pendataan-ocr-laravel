<?php

declare(strict_types=1);

namespace App\Services\DataTable\Query;

use App\Models\PengajuanLayanan;
use App\Services\DataTable\FilterService;
use App\Services\DataTable\SearchService;
use App\Services\DataTable\SortingService;
use Illuminate\Database\Eloquent\Builder;

final class LayananAdministrasiQuery
{
    public function __construct(
        private readonly SearchService $search,
        private readonly FilterService $filter,
        private readonly SortingService $sorting,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: Builder<PengajuanLayanan>, filtered: Builder<PengajuanLayanan>}
     */
    public function queries(array $filters): array
    {
        $total = $this->base();
        $filtered = $this->base();
        $term = $filters['search']['value'] ?? '';
        $this->search->apply($filtered, is_string($term) ? $term : '', ['kode_pengajuan'], [
            'pemohon' => ['nama'],
            'penduduk' => ['nama_lengkap'],
            'layanan' => ['nama'],
        ]);
        $this->filter->apply($filtered, 'status', $filters['status'] ?? null);
        $this->filter->apply($filtered, 'id_layanan', $filters['jenis_layanan'] ?? null);
        $this->filter->applyDateRange($filtered, 'tanggal_pengajuan', $filters['tanggal_mulai'] ?? null, $filters['tanggal_akhir'] ?? null);

        return ['total' => $total, 'filtered' => $this->sorting->apply(
            $filtered,
            $filters['sort'] ?? null,
            $filters['direction'] ?? null,
            ['tanggal_pengajuan' => 'tanggal_pengajuan', 'status' => 'status', 'nama_layanan' => 'id_layanan'],
            'tanggal_pengajuan',
        )];
    }

    /** @return Builder<PengajuanLayanan> */
    private function base(): Builder
    {
        return PengajuanLayanan::query()->with([
            'layanan:id_layanan,nama',
            'pemohon:id_user,nama',
            'penduduk:id_penduduk,nama_lengkap',
        ]);
    }
}

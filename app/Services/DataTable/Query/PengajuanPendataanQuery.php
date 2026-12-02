<?php

declare(strict_types=1);

namespace App\Services\DataTable\Query;

use App\Models\PengajuanPendataan;
use App\Services\DataTable\FilterService;
use App\Services\DataTable\SearchService;
use App\Services\DataTable\SortingService;
use Illuminate\Database\Eloquent\Builder;

final class PengajuanPendataanQuery
{
    public function __construct(
        private readonly SearchService $search,
        private readonly FilterService $filter,
        private readonly SortingService $sorting,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: Builder<PengajuanPendataan>, filtered: Builder<PengajuanPendataan>}
     */
    public function queries(array $filters): array
    {
        $total = $this->base($filters);
        $filtered = $this->base($filters);
        $term = $filters['search']['value'] ?? '';
        $this->search->apply($filtered, is_string($term) ? $term : '', ['kode_pengajuan'], [
            'dataUsulan' => ['nama_lengkap_usulan', 'nik'],
        ]);
        $this->filter->apply($filtered, 'status', $filters['status'] ?? null);
        $this->filter->apply($filtered, 'jenis_pengajuan', $filters['jenis_pengajuan'] ?? null);
        $this->filter->applyDateRange($filtered, 'tanggal_pengajuan', $filters['tanggal_mulai'] ?? null, $filters['tanggal_akhir'] ?? null);

        return ['total' => $total, 'filtered' => $this->sorting->apply(
            $filtered,
            $filters['sort'] ?? null,
            $filters['direction'] ?? null,
            ['tanggal_pengajuan' => 'tanggal_pengajuan', 'status' => 'status', 'jenis_pengajuan' => 'jenis_pengajuan'],
            'tanggal_pengajuan',
        )];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<PengajuanPendataan>
     */
    private function base(array $filters = []): Builder
    {
        return PengajuanPendataan::query()
            ->when(($filters['bagian'] ?? null) === 'ringkasan', fn (Builder $query): Builder => $query->whereIn('status', ['Pending', 'Revisi']))
            ->with([
                'pembuat:id_user,nama',
                'dataUsulan:id_pengajuan,nama_lengkap_usulan,nik',
                'kkTarget:id_kk,nomor_kk',
            ]);
    }
}

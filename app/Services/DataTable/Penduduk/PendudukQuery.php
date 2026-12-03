<?php

declare(strict_types=1);

namespace App\Services\DataTable\Penduduk;

use App\Enums\JenisKelamin;
use App\Enums\RoleKk;
use App\Enums\StatusHunian;
use App\Models\Penduduk;
use App\Services\DataTable\FilterService;
use App\Services\DataTable\PaginationService;
use App\Services\DataTable\SearchService;
use App\Services\DataTable\SortingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class PendudukQuery
{
    public function __construct(
        private readonly SearchService $search,
        private readonly FilterService $filter,
        private readonly SortingService $sorting,
        private readonly PaginationService $pagination,
    ) {}

    /** @param array<string, mixed> $filters */
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Penduduk>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->pagination->paginate($this->build($filters), $filters['per_page'] ?? 10);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: Builder<Penduduk>, filtered: Builder<Penduduk>}
     */
    public function queries(array $filters): array
    {
        $total = $this->base();
        $filtered = $this->build($filters);

        return ['total' => $total, 'filtered' => $filtered];
    }

    /** @param array<string, mixed> $filters */
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Penduduk>
     */
    public function build(array $filters): Builder
    {
        $query = $this->base();

        $query = $this->search->apply(
            $query,
            $filters['cari'] ?? null,
            ['nama_lengkap', 'nik'],
            ['kartuKeluarga' => ['nomor_kk']],
        );

        $this->filter->apply($query, 'status_hunian', $filters['status_hunian'] ?? null);
        $this->filter->apply($query, 'jenis_kelamin', $filters['jenis_kelamin'] ?? null);
        $this->filter->apply($query, 'role_kk', $filters['status_kk'] ?? null);
        $this->filter->applyDateRange($query, 'created_at', $filters['tanggal_mulai'] ?? null, $filters['tanggal_akhir'] ?? null);

        return $this->sorting->apply(
            $query,
            $filters['sort'] ?? null,
            $filters['direction'] ?? null,
            ['nama_lengkap' => 'nama_lengkap', 'tanggal_pendataan' => 'updated_at'],
            'updated_at',
        )->orderBy('id_penduduk', 'desc');
    }

    /** @return Builder<Penduduk> */
    private function base(): Builder
    {
        return Penduduk::query()
            ->select([
                'id_penduduk', 'nik', 'nama_lengkap', 'jenis_kelamin', 'status_hunian',
                'role_kk', 'id_kk', 'created_at', 'updated_at',
            ])
            ->with([
                'kartuKeluarga:id_kk,nomor_kk,id_wilayah',
                'kartuKeluarga.wilayah:id_wilayah,nama_jalan,nomor_rumah,blok',
            ]);
    }

    /** @return array<string, list<string>> */
    public static function options(): array
    {
        return [
            'status_hunian' => array_map(static fn (StatusHunian $item): string => $item->value, StatusHunian::cases()),
            'jenis_kelamin' => array_map(static fn (JenisKelamin $item): string => $item->value, JenisKelamin::cases()),
            'status_kk' => array_map(static fn (RoleKk $item): string => $item->value, RoleKk::cases()),
        ];
    }
}

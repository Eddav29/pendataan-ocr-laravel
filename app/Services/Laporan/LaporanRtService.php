<?php

declare(strict_types=1);

namespace App\Services\Laporan;

use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanLayanan;
use App\Models\PengajuanPendataan;
use App\Models\Wilayah;
use Illuminate\Support\Carbon;

class LaporanRtService
{
    /**
     * @return array<string, mixed>
     */
    public function ringkas(?string $mulai, ?string $akhir): array
    {
        $periodeMulai = $mulai ? Carbon::parse($mulai, config('app.timezone'))->startOfDay() : now()->subDays(29)->startOfDay();
        $periodeAkhir = $akhir ? Carbon::parse($akhir, config('app.timezone'))->endOfDay() : now()->endOfDay();

        $penduduk = Penduduk::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(status_hunian = 'Tetap') as tetap")
            ->selectRaw("SUM(status_hunian = 'Kontrak') as kontrak")
            ->selectRaw("SUM(status_hunian = 'Kos') as kos")
            ->toBase()
            ->first();

        $statusPendataan = PengajuanPendataan::query()
            ->whereBetween('tanggal_pengajuan', [$periodeMulai, $periodeAkhir])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $statusLayanan = PengajuanLayanan::query()
            ->whereBetween('tanggal_pengajuan', [$periodeMulai, $periodeAkhir])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $trenPendataan = PengajuanPendataan::query()
            ->whereBetween('tanggal_pengajuan', [$periodeMulai, $periodeAkhir])
            ->selectRaw("DATE_FORMAT(tanggal_pengajuan, '%Y-%m-%d') as periode")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('periode')
            ->orderBy('periode')
            ->toBase()
            ->get()
            ->map(fn ($row): array => ['periode' => (string) $row->periode, 'total' => (int) $row->total])
            ->all();

        $wilayah = Wilayah::query()
            ->withCount('kartuKeluarga')
            ->with(['kartuKeluarga' => static fn ($query) => $query->withCount('anggota')])
            ->orderBy('rt')
            ->orderBy('rw')
            ->orderBy('nama_jalan')
            ->get()
            ->map(fn (Wilayah $row): array => [
                'nama' => trim($row->nama_jalan.' No. '.$row->nomor_rumah.($row->blok ? ' Blok '.$row->blok : '').' RT '.$row->rt.'/RW '.$row->rw),
                'penduduk' => (int) $row->kartuKeluarga->sum('anggota_count'),
                'kk' => (int) $row->kartu_keluarga_count,
            ])
            ->all();

        return [
            'periode' => [
                'mulai' => $periodeMulai->toDateString(),
                'akhir' => $periodeAkhir->toDateString(),
            ],
            'penduduk' => [
                'total' => (int) ($penduduk->total ?? 0),
                'tetap' => (int) ($penduduk->tetap ?? 0),
                'kontrak' => (int) ($penduduk->kontrak ?? 0),
                'kos' => (int) ($penduduk->kos ?? 0),
            ],
            'kk' => [
                'total' => KartuKeluarga::query()->count(),
                'anggota' => Penduduk::query()->whereNotNull('id_kk')->count(),
            ],
            'status_pendataan' => $statusPendataan,
            'status_layanan' => $statusLayanan,
            'tren_pendataan' => $trenPendataan,
            'wilayah' => $wilayah,
        ];
    }
}

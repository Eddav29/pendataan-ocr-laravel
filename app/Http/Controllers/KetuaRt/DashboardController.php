<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Http\Controllers\Controller;
use App\Http\Requests\KetuaRt\PendudukTableRequest;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Services\DataTable\ExportService;
use App\Services\DataTable\Penduduk\PendudukQuery;
use App\Support\Masker;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(PendudukTableRequest $request, PendudukQuery $pendudukQuery): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $bagianDiizinkan = ['ringkasan', 'validasi', 'penduduk', 'kk', 'administrasi'];
        $bagianInput = $request->string('bagian')->toString();
        $bagian = in_array($bagianInput, $bagianDiizinkan, true) ? $bagianInput : 'ringkasan';

        $hitunganStatus = PengajuanPendataan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statistik = [
            'total_penduduk' => Penduduk::query()->count(),
            'total_kk' => KartuKeluarga::query()->count(),
            'pending' => (int) ($hitunganStatus['Pending'] ?? 0),
            'revisi' => (int) ($hitunganStatus['Revisi'] ?? 0),
            'disetujui' => (int) ($hitunganStatus['Disetujui'] ?? 0),
            'ditolak' => (int) ($hitunganStatus['Ditolak'] ?? 0),
        ];

        $kataCari = trim($request->string('cari')->toString());
        $statusFilter = $request->string('status')->toString();
        $statusDiizinkan = ['Pending', 'Revisi', 'Disetujui', 'Ditolak'];
        $statusFilter = in_array($statusFilter, $statusDiizinkan, true) ? $statusFilter : null;

        $pengajuan = in_array($bagian, ['ringkasan', 'validasi'], true)
            ? PengajuanPendataan::query()
                ->with([
                    'pembuat:id_user,nama',
                    'dataUsulan:id_pengajuan,nama_lengkap_usulan,nik',
                    'kkTarget:id_kk,nomor_kk',
                ])
                ->whereIn('status', ['Pending', 'Revisi', 'Ditolak', 'Disetujui'])
                ->when($bagian === 'ringkasan', fn ($query) => $query->whereIn('status', ['Pending', 'Revisi']))
                ->when($statusFilter !== null, fn ($query) => $query->where('status', $statusFilter))
                ->when($kataCari !== '', function ($query) use ($kataCari): void {
                    $query->where(function ($query) use ($kataCari): void {
                        $query->where('kode_pengajuan', 'like', '%'.$kataCari.'%')
                            ->orWhereHas('dataUsulan', function ($query) use ($kataCari): void {
                                $query->where('nama_lengkap_usulan', 'like', '%'.$kataCari.'%')
                                    ->orWhere('nik', 'like', '%'.$kataCari.'%');
                            });
                    });
                })
                ->latest('tanggal_pengajuan')
                ->paginate(15)
                ->withQueryString()
            : null;

        $daftarPenduduk = $bagian === 'penduduk'
            ? $pendudukQuery->paginate($request->filters())
            : null;

        $daftarKk = $bagian === 'kk'
            ? KartuKeluarga::query()
                ->with(['wilayah:id_wilayah,nama_jalan,nomor_rumah,blok,rt,rw'])
                ->withCount('anggota')
                ->orderBy('nomor_kk')
                ->paginate(25)
                ->withQueryString()
            : null;

        return view('ketua-rt.dashboard', [
            'user' => $user,
            'bagian' => $bagian,
            'statistik' => $statistik,
            'pengajuan' => $pengajuan,
            'daftarPenduduk' => $daftarPenduduk,
            'pendudukFilter' => $request->filters(),
            'pendudukOptions' => PendudukQuery::options(),
            'daftarKk' => $daftarKk,
            'kataCari' => $kataCari,
            'statusFilter' => $statusFilter,
            'notifikasiTerbaru' => $user->notifications()->latest()->limit(5)->get(),
        ]);
    }

    public function exportPenduduk(
        PendudukTableRequest $request,
        PendudukQuery $pendudukQuery,
        ExportService $exportService,
    ): StreamedResponse {
        $filters = $request->filters();
        $query = $pendudukQuery->build($filters);
        $ids = array_map('intval', $filters['ids'] ?? []);

        if ($ids !== []) {
            $query->whereKey($ids);
        }

        return $exportService->csv(
            $query,
            ['No', 'Nama Lengkap', 'NIK', 'Nomor KK', 'Jenis Kelamin', 'Status Hunian', 'Status dalam KK', 'Tanggal Pendataan'],
            static function (Penduduk $penduduk): array {
                $nomorKk = $penduduk->kartuKeluarga?->nomor_kk;

                return [
                    $penduduk->id_penduduk,
                    $penduduk->nama_lengkap,
                    Masker::nik($penduduk->nik) ?? '—',
                    $nomorKk === null ? '—' : substr($nomorKk, 0, 4).str_repeat('*', max(0, strlen($nomorKk) - 4)),
                    $penduduk->jenis_kelamin?->value ?? '—',
                    $penduduk->status_hunian?->value ?? '—',
                    $penduduk->role_kk?->value ?? '—',
                    $penduduk->created_at?->format('Y-m-d') ?? '—',
                ];
            },
            'data-penduduk-'.now()->format('Y-m-d').'.csv',
        );
    }
}

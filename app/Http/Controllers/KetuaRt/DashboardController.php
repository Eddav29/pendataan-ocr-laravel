<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Enums\KategoriLog;
use App\Enums\RoleUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\KetuaRt\KartuKeluargaTableRequest;
use App\Http\Requests\KetuaRt\LayananAdministrasiTableRequest;
use App\Http\Requests\KetuaRt\PendudukManageRequest;
use App\Http\Requests\KetuaRt\PendudukTableRequest;
use App\Http\Requests\KetuaRt\PengajuanPendataanTableRequest;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanLayanan;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\DataTable\ExportService;
use App\Services\DataTable\Penduduk\PendudukQuery;
use App\Services\DataTable\Query\KartuKeluargaQuery;
use App\Services\DataTable\Query\LayananAdministrasiQuery;
use App\Services\DataTable\Query\PengajuanPendataanQuery;
use App\Services\DataTable\ServerSideService;
use App\Services\Audit\AuditLogger;
use App\Services\Penduduk\PendudukManagementService;
use App\Support\Masker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'wilayahPilihan' => Wilayah::query()->select(['id_wilayah', 'nama_jalan', 'nomor_rumah', 'blok'])->orderBy('nama_jalan')->orderBy('nomor_rumah')->get(),
            'kataCari' => $kataCari,
            'statusFilter' => $statusFilter,
            'notifikasiTerbaru' => $user->notifications()->latest()->limit(5)->get(),
        ]);
    }

    public function pendudukData(PendudukTableRequest $request, PendudukQuery $query, ServerSideService $server): JsonResponse
    {
        $payload = $server->respond($request, function (array $filters) use ($query): array {
            $filters['cari'] = $filters['search']['value'] ?? ($filters['cari'] ?? null);

            return $query->queries($filters);
        }, function (Penduduk $penduduk, int $nomor) use ($request): array {
            $nomorKk = $penduduk->kartuKeluarga?->nomor_kk;

            $baris = [
                'no' => $nomor,
                'id' => $penduduk->id_penduduk,
                'nama' => $penduduk->nama_lengkap,
                'nik' => Masker::nik($penduduk->nik) ?? '—',
                'nomor_kk' => $nomorKk ? substr($nomorKk, 0, 4).str_repeat('*', max(0, strlen($nomorKk) - 4)) : '—',
                'jenis_kelamin' => $penduduk->jenis_kelamin?->value,
                'status_hunian' => $penduduk->status_hunian?->value,
                'status_kk' => $penduduk->role_kk?->value,
                'tanggal_pendataan' => $penduduk->created_at?->format('d-m-Y'),
                'umur' => $penduduk->tanggal_lahir?->age,
                'detail_url' => route('ketua-rt.penduduk.show', $penduduk),
                'can_manage' => $request->user()?->role_user === RoleUser::KetuaRT,
            ];

            if ($baris['can_manage']) {
                $baris['edit_url'] = route('ketua-rt.penduduk.edit', $penduduk);
                $baris['archive_url'] = route('ketua-rt.penduduk.archive', $penduduk);
            }

            return $baris;
        });

        return response()->json($payload);
    }

    public function kartuKeluargaData(KartuKeluargaTableRequest $request, KartuKeluargaQuery $query, ServerSideService $server): JsonResponse
    {
        return response()->json($server->respond($request, fn (array $filters): array => $query->queries($filters), static function (KartuKeluarga $kk, int $nomor): array {
            $wilayah = $kk->wilayah;
            $nomorKk = $kk->nomor_kk;

            return [
                'no' => $nomor,
                'id' => $kk->id_kk,
                'nomor_kk' => $nomorKk ? substr($nomorKk, 0, 4).str_repeat('*', max(0, strlen($nomorKk) - 4)) : 'Belum bernomor',
                'kepala_keluarga' => optional($kk->kepalaKeluarga)->nama_lengkap ?? '—',
                'wilayah' => $wilayah ? trim($wilayah->nama_jalan.' No. '.$wilayah->nomor_rumah.' (Blok '.$wilayah->blok.')') : '—',
                'jumlah_anggota' => $kk->anggota_count,
                'tanggal_pendataan' => $kk->created_at?->format('d-m-Y'),
                'detail_url' => route('ketua-rt.kk.show', $kk),
            ];
        }));
    }

    public function pengajuanPendataanData(PengajuanPendataanTableRequest $request, PengajuanPendataanQuery $query, ServerSideService $server): JsonResponse
    {
        return response()->json($server->respond($request, fn (array $filters): array => $query->queries($filters), static function (PengajuanPendataan $item, int $nomor): array {
            return [
                'no' => $nomor,
                'id' => $item->id_pengajuan,
                'kode' => $item->kode_pengajuan ?: $item->nomor_registrasi,
                'jenis' => $item->jenis_pengajuan?->value,
                'nama' => optional($item->dataUsulan)->nama_lengkap_usulan ?? 'Nama belum tersedia',
                'nik' => Masker::nik($item->dataUsulan?->nik) ?? '—',
                'nomor_kk' => $item->kkTarget?->nomor_kk ? substr($item->kkTarget->nomor_kk, 0, 4).str_repeat('*', max(0, strlen($item->kkTarget->nomor_kk) - 4)) : '—',
                'status' => $item->status?->value,
                'tanggal' => $item->tanggal_pengajuan?->format('d-m-Y H:i'),
                'detail_url' => route('pendataan.status', $item),
                'approve_url' => route('pendataan.approve', $item),
                'revision_url' => route('pendataan.revisi', $item),
                'reject_url' => route('pendataan.tolak', $item),
                'can_act' => in_array($item->status?->value, ['Pending', 'Revisi'], true),
            ];
        }));
    }

    public function layananAdministrasiData(LayananAdministrasiTableRequest $request, LayananAdministrasiQuery $query, ServerSideService $server): JsonResponse
    {
        return response()->json($server->respond($request, fn (array $filters): array => $query->queries($filters), static function (PengajuanLayanan $item, int $nomor): array {
            return [
                'no' => $nomor,
                'id' => $item->id_pengajuan_layanan,
                'kode' => $item->kode_pengajuan,
                'layanan' => optional($item->layanan)->nama ?? '—',
                'pemohon' => optional($item->pemohon)->nama ?? '—',
                'penduduk' => optional($item->penduduk)->nama_lengkap ?? '—',
                'status' => $item->status?->value,
                'tanggal' => $item->tanggal_pengajuan?->format('d-m-Y H:i'),
                'detail_url' => route('ketua-rt.layanan.show', $item),
            ];
        }));
    }

    public function createPenduduk(): View
    {
        return view('ketua-rt.penduduk.form', [
            'penduduk' => null,
            'daftarKk' => KartuKeluarga::query()->with('wilayah:id_wilayah,nama_jalan,nomor_rumah,blok')->orderBy('nomor_kk')->get(),
        ]);
    }

    public function storePenduduk(PendudukManageRequest $request, PendudukManagementService $service): RedirectResponse
    {
        $service->create($request->validatedData());

        return redirect()->route('ketua-rt.dashboard', ['bagian' => 'penduduk'])
            ->with('status', 'Penduduk berhasil ditambahkan.');
    }

    public function showPenduduk(Penduduk $penduduk): View
    {
        $penduduk->load(['kartuKeluarga.wilayah', 'user']);

        return view('ketua-rt.penduduk.show', ['penduduk' => $penduduk]);
    }

    public function editPenduduk(Penduduk $penduduk): View
    {
        $penduduk->load(['kartuKeluarga']);

        return view('ketua-rt.penduduk.form', [
            'penduduk' => $penduduk,
            'daftarKk' => KartuKeluarga::query()->with('wilayah:id_wilayah,nama_jalan,nomor_rumah,blok')->orderBy('nomor_kk')->get(),
        ]);
    }

    public function updatePenduduk(PendudukManageRequest $request, Penduduk $penduduk, PendudukManagementService $service): RedirectResponse
    {
        $service->update($penduduk, $request->validatedData());

        return redirect()->route('ketua-rt.penduduk.show', $penduduk)
            ->with('status', 'Data penduduk berhasil diperbarui.');
    }

    public function archivePenduduk(
        Request $request,
        Penduduk $penduduk,
        PendudukManagementService $service,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless($request->user()?->role_user === RoleUser::KetuaRT, 403);
        $service->archive($penduduk);
        $auditLogger->catat(
            KategoriLog::Administratif,
            'penduduk.diarsipkan',
            Penduduk::class,
            $penduduk->id_penduduk,
            ['hasil' => 'soft_deleted'],
            ['deleted_at' => $penduduk->deleted_at?->toIso8601String()],
        );

        return redirect()->route('ketua-rt.dashboard', ['bagian' => 'penduduk'])
            ->with('status', 'Penduduk berhasil diarsipkan. Data tetap tersimpan pada halaman arsip.');
    }

    public function archivedPenduduk(): View
    {
        return view('ketua-rt.penduduk.arsip', [
            'daftarPenduduk' => Penduduk::onlyTrashed()
                ->with(['kartuKeluarga', 'user'])
                ->latest('deleted_at')
                ->paginate(20),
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
                    optional($penduduk->jenis_kelamin)->value ?? '—',
                    optional($penduduk->status_hunian)->value ?? '—',
                    optional($penduduk->role_kk)->value ?? '—',
                    $penduduk->created_at?->format('Y-m-d') ?? '—',
                ];
            },
            'data-penduduk-'.now()->format('Y-m-d').'.csv',
        );
    }
}

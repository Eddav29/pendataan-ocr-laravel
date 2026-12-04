<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Enums\KategoriLog;
use App\Enums\RoleUser;
use App\Enums\StatusLayanan;
use App\Http\Controllers\Controller;
use App\Models\DokumenLayanan;
use App\Models\LayananAdministrasi;
use App\Models\PengajuanLayanan;
use App\Models\RiwayatPengajuanLayanan;
use App\Services\Audit\AuditLogger;
use App\Services\Notifikasi\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LayananAdministrasiController extends Controller
{
    public function index(Request $request): View
    {
        $kataCari = trim($request->string('cari')->toString());
        $statusFilter = $request->string('status')->toString();
        $statusDiizinkan = array_map(
            static fn (StatusLayanan $status): string => $status->value,
            StatusLayanan::cases(),
        );
        $statusFilter = in_array($statusFilter, $statusDiizinkan, true) ? $statusFilter : null;

        $pengajuan = PengajuanLayanan::query()
            ->with([
                'layanan:id_layanan,nama',
                'pemohon:id_user,nama',
                'penduduk:id_penduduk,nama_lengkap',
            ])
            ->when($statusFilter !== null, fn ($query) => $query->where('status', $statusFilter))
            ->when($kataCari !== '', function ($query) use ($kataCari): void {
                $query->where(function ($query) use ($kataCari): void {
                    $query->where('kode_pengajuan', 'like', '%'.$kataCari.'%')
                        ->orWhereHas('pemohon', fn ($query) => $query->where('nama', 'like', '%'.$kataCari.'%'))
                        ->orWhereHas('penduduk', fn ($query) => $query->where('nama_lengkap', 'like', '%'.$kataCari.'%'));
                });
            })
            ->latest('tanggal_pengajuan')
            ->paginate(15)
            ->withQueryString();

        return view('ketua-rt.layanan.index', [
            'pengajuan' => $pengajuan,
            'kataCari' => $kataCari,
            'statusFilter' => $statusFilter,
            'statusPilihan' => StatusLayanan::cases(),
            'layananPilihan' => LayananAdministrasi::query()->where('aktif', true)->orderBy('nama')->get(['id_layanan', 'nama']),
        ]);
    }

    public function show(PengajuanLayanan $pengajuan): View
    {
        $pengajuan->load([
            'layanan',
            'pemohon:id_user,nama,email',
            'penduduk',
            'validator:id_user,nama',
            'dokumen',
            'riwayat.user:id_user,nama',
        ]);

        return view('ketua-rt.layanan.show', ['pengajuan' => $pengajuan]);
    }

    public function proses(
        Request $request,
        PengajuanLayanan $pengajuan,
        AuditLogger $auditLogger,
        NotifikasiService $notifikasiService,
    ): RedirectResponse {
        abort_unless(in_array($request->user()?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        DB::transaction(function () use ($pengajuan, $request, $auditLogger): void {
            $pengajuanTerkunci = PengajuanLayanan::query()
                ->whereKey($pengajuan->id_pengajuan_layanan)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($pengajuanTerkunci->id_pemohon !== $request->user()->id_user, 403);
            abort_unless($pengajuanTerkunci->status === StatusLayanan::Pending, 422);

            $pengajuanTerkunci->update([
                'status' => StatusLayanan::Diproses,
                'id_validator' => $request->user()->id_user,
            ]);

            RiwayatPengajuanLayanan::create([
                'id_pengajuan_layanan' => $pengajuanTerkunci->id_pengajuan_layanan,
                'id_user' => $request->user()->id_user,
                'status' => StatusLayanan::Diproses,
                'catatan' => 'Pengajuan mulai diproses oleh petugas administrasi.',
                'waktu' => now(),
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'layanan_mulai_diproses',
                'PengajuanLayanan',
                $pengajuanTerkunci->id_pengajuan_layanan,
                ['status' => 'Pending'],
                ['status' => 'Diproses'],
            );
        }, 3);

        $notifikasiService->kirim(
            $pengajuan->pemohon,
            'Pengajuan layanan sedang diproses',
            'Petugas administrasi telah mulai memproses pengajuan layanan Anda.',
            route('warga.layanan.show', $pengajuan),
            'layanan_diproses_'.$pengajuan->id_pengajuan_layanan,
        );

        return back()->with('status', 'Pengajuan mulai diproses.');
    }

    public function revisi(
        Request $request,
        PengajuanLayanan $pengajuan,
        AuditLogger $auditLogger,
        NotifikasiService $notifikasiService,
    ): RedirectResponse {
        abort_unless(in_array($request->user()?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        $validated = $request->validate([
            'catatan_revisi' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($pengajuan, $validated, $request, $auditLogger): void {
            $pengajuanTerkunci = PengajuanLayanan::query()
                ->whereKey($pengajuan->id_pengajuan_layanan)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($pengajuanTerkunci->id_pemohon !== $request->user()->id_user, 403);
            abort_unless(in_array($pengajuanTerkunci->status, [
                StatusLayanan::Pending,
                StatusLayanan::Diproses,
            ], true), 422);

            $pengajuanTerkunci->update([
                'status' => StatusLayanan::Revisi,
                'catatan_revisi' => $validated['catatan_revisi'],
                'id_validator' => $request->user()->id_user,
            ]);

            RiwayatPengajuanLayanan::create([
                'id_pengajuan_layanan' => $pengajuanTerkunci->id_pengajuan_layanan,
                'id_user' => $request->user()->id_user,
                'status' => StatusLayanan::Revisi,
                'catatan' => $validated['catatan_revisi'],
                'waktu' => now(),
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'layanan_diminta_revisi',
                'PengajuanLayanan',
                $pengajuanTerkunci->id_pengajuan_layanan,
                ['status' => $pengajuanTerkunci->status->value],
                ['status' => 'Revisi', 'catatan' => $validated['catatan_revisi']],
            );
        }, 3);

        $notifikasiService->kirim(
            $pengajuan->pemohon,
            'Pengajuan layanan memerlukan revisi',
            'Petugas administrasi meminta perbaikan pada pengajuan layanan Anda.',
            route('warga.layanan.show', $pengajuan),
            'layanan_revisi_'.$pengajuan->id_pengajuan_layanan,
        );

        return back()->with('status', 'Permintaan revisi berhasil dikirim.');
    }

    public function tolak(
        Request $request,
        PengajuanLayanan $pengajuan,
        AuditLogger $auditLogger,
        NotifikasiService $notifikasiService,
    ): RedirectResponse {
        abort_unless(in_array($request->user()?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($pengajuan, $validated, $request, $auditLogger): void {
            $pengajuanTerkunci = PengajuanLayanan::query()
                ->whereKey($pengajuan->id_pengajuan_layanan)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($pengajuanTerkunci->id_pemohon !== $request->user()->id_user, 403);
            abort_unless(in_array($pengajuanTerkunci->status, [
                StatusLayanan::Pending,
                StatusLayanan::Diproses,
                StatusLayanan::Revisi,
            ], true), 422);

            $pengajuanTerkunci->update([
                'status' => StatusLayanan::Ditolak,
                'alasan_penolakan' => $validated['alasan_penolakan'],
                'id_validator' => $request->user()->id_user,
                'tanggal_validasi' => now(),
            ]);

            RiwayatPengajuanLayanan::create([
                'id_pengajuan_layanan' => $pengajuanTerkunci->id_pengajuan_layanan,
                'id_user' => $request->user()->id_user,
                'status' => StatusLayanan::Ditolak,
                'catatan' => $validated['alasan_penolakan'],
                'waktu' => now(),
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'layanan_ditolak',
                'PengajuanLayanan',
                $pengajuanTerkunci->id_pengajuan_layanan,
                ['status' => $pengajuanTerkunci->status->value],
                ['status' => 'Ditolak', 'alasan' => $validated['alasan_penolakan']],
            );
        }, 3);

        $notifikasiService->kirim(
            $pengajuan->pemohon,
            'Pengajuan layanan ditolak',
            'Pengajuan layanan Anda ditolak. Periksa alasan pada detail pengajuan.',
            route('warga.layanan.show', $pengajuan),
            'layanan_ditolak_'.$pengajuan->id_pengajuan_layanan,
        );

        return back()->with('status', 'Pengajuan ditolak.');
    }

    public function selesai(
        Request $request,
        PengajuanLayanan $pengajuan,
        AuditLogger $auditLogger,
        NotifikasiService $notifikasiService,
    ): RedirectResponse {
        abort_unless(in_array($request->user()?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        $validated = $request->validate([
            'catatan_penyelesaian' => ['nullable', 'string', 'max:2000'],
            'dokumen_keluaran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        DB::transaction(function () use ($pengajuan, $validated, $request, $auditLogger): void {
            $pengajuanTerkunci = PengajuanLayanan::query()
                ->whereKey($pengajuan->id_pengajuan_layanan)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($pengajuanTerkunci->id_pemohon !== $request->user()->id_user, 403);
            abort_unless($pengajuanTerkunci->status === StatusLayanan::Diproses, 422);

            $dokumen = $request->file('dokumen_keluaran');
            if ($dokumen instanceof UploadedFile) {
                $lokasi = 'layanan/'.$pengajuanTerkunci->id_pengajuan_layanan.'/keluaran/'.Str::lower(Str::random(32)).'.'.$dokumen->getClientOriginalExtension();
                Storage::disk('identitas')->putFileAs(
                    dirname($lokasi),
                    $dokumen,
                    basename($lokasi),
                );

                DokumenLayanan::create([
                    'id_pengajuan_layanan' => $pengajuanTerkunci->id_pengajuan_layanan,
                    'jenis' => 'keluaran',
                    'nama_asli' => $dokumen->getClientOriginalName(),
                    'lokasi_berkas' => $lokasi,
                    'mime_type' => $dokumen->getMimeType(),
                    'ukuran' => $dokumen->getSize(),
                    'waktu_unggah' => now(),
                ]);
            }

            $pengajuanTerkunci->update([
                'status' => StatusLayanan::Selesai,
                'id_validator' => $request->user()->id_user,
                'tanggal_validasi' => now(),
            ]);

            RiwayatPengajuanLayanan::create([
                'id_pengajuan_layanan' => $pengajuanTerkunci->id_pengajuan_layanan,
                'id_user' => $request->user()->id_user,
                'status' => StatusLayanan::Selesai,
                'catatan' => $validated['catatan_penyelesaian'] ?: 'Pengajuan layanan telah selesai diproses.',
                'waktu' => now(),
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'layanan_diselesaikan',
                'PengajuanLayanan',
                $pengajuanTerkunci->id_pengajuan_layanan,
                ['status' => 'Diproses'],
                ['status' => 'Selesai'],
            );
        }, 3);

        $notifikasiService->kirim(
            $pengajuan->pemohon,
            'Pengajuan layanan selesai',
            'Pengajuan layanan Anda telah selesai diproses.',
            route('warga.layanan.show', $pengajuan),
            'layanan_selesai_'.$pengajuan->id_pengajuan_layanan,
        );

        return back()->with('status', 'Pengajuan layanan telah diselesaikan.');
    }

    public function unduh(Request $request, int $idPengajuan, int $idDokumen, AuditLogger $auditLogger): StreamedResponse
    {
        abort_unless(in_array($request->user()?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);
        $pengajuan = PengajuanLayanan::query()->findOrFail($idPengajuan);
        $dokumen = DokumenLayanan::query()->findOrFail($idDokumen);
        abort_unless((int) $dokumen->id_pengajuan_layanan === (int) $pengajuan->id_pengajuan_layanan, 404);
        abort_unless(Storage::disk('identitas')->exists($dokumen->lokasi_berkas), 404);
        $aktor = $request->user();
        $auditLogger->catat(
            KategoriLog::Keamanan,
            'dokumen_layanan.diunduh',
            'DokumenLayanan',
            $dokumen->id_dokumen_layanan,
            nilaiBaru: [
                'id_pengajuan_layanan' => $pengajuan->id_pengajuan_layanan,
                'jenis' => $dokumen->jenis,
            ],
            aktor: $aktor,
        );

        return Storage::disk('identitas')->download(
            $dokumen->lokasi_berkas,
            $dokumen->nama_asli,
            $dokumen->mime_type ? ['Content-Type' => $dokumen->mime_type] : [],
        );
    }
}

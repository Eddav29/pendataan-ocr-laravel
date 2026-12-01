<?php

declare(strict_types=1);

namespace App\Http\Controllers\Warga;

use App\Enums\KategoriLog;
use App\Enums\StatusLayanan;
use App\Http\Controllers\Controller;
use App\Models\DokumenLayanan;
use App\Models\LayananAdministrasi;
use App\Models\PengajuanLayanan;
use App\Models\RiwayatPengajuanLayanan;
use App\Models\User;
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
        return view('warga.layanan.index', [
            'layanan' => LayananAdministrasi::query()
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(),
            'riwayat' => PengajuanLayanan::query()
                ->where('id_pemohon', $request->user()->id_user)
                ->with('layanan:id_layanan,nama')
                ->latest('tanggal_pengajuan')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(LayananAdministrasi $layanan): View
    {
        abort_unless($layanan->aktif, 404);

        return view('warga.layanan.create', ['layanan' => $layanan]);
    }

    public function store(
        Request $request,
        LayananAdministrasi $layanan,
        AuditLogger $auditLogger,
        NotifikasiService $notifikasiService,
    ): RedirectResponse {
        abort_unless($layanan->aktif, 404);

        $validated = $request->validate([
            'keperluan' => ['required', 'string', 'max:500'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'dokumen.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'dokumen.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless($user->penduduk !== null, 422);

        $pengajuan = DB::transaction(function () use (
            $request,
            $layanan,
            $validated,
            $user,
            $auditLogger,
        ): PengajuanLayanan {
            $pengajuan = PengajuanLayanan::create([
                'kode_pengajuan' => null,
                'id_layanan' => $layanan->id_layanan,
                'id_pemohon' => $user->id_user,
                'id_penduduk' => $user->id_penduduk,
                'status' => StatusLayanan::Pending,
                'data_pengajuan' => [
                    'keperluan' => $validated['keperluan'],
                    'keterangan' => $validated['keterangan'] ?? null,
                ],
                'tanggal_pengajuan' => now(),
            ]);

            $kode = 'ADM-'.now()->format('Y').'-'.str_pad((string) $pengajuan->id_pengajuan_layanan, 5, '0', STR_PAD_LEFT);
            $pengajuan->update(['kode_pengajuan' => $kode]);

            foreach ((array) $request->file('dokumen', []) as $dokumen) {
                if (! $dokumen instanceof UploadedFile) {
                    continue;
                }

                $lokasi = 'layanan/'.$pengajuan->id_pengajuan_layanan.'/pendukung/'.Str::lower(Str::random(32)).'.'.$dokumen->getClientOriginalExtension();
                Storage::disk('identitas')->putFileAs(
                    dirname($lokasi),
                    $dokumen,
                    basename($lokasi),
                );

                DokumenLayanan::create([
                    'id_pengajuan_layanan' => $pengajuan->id_pengajuan_layanan,
                    'jenis' => 'pendukung',
                    'nama_asli' => $dokumen->getClientOriginalName(),
                    'lokasi_berkas' => $lokasi,
                    'mime_type' => $dokumen->getMimeType(),
                    'ukuran' => $dokumen->getSize(),
                    'waktu_unggah' => now(),
                ]);
            }

            RiwayatPengajuanLayanan::create([
                'id_pengajuan_layanan' => $pengajuan->id_pengajuan_layanan,
                'id_user' => $user->id_user,
                'status' => StatusLayanan::Pending,
                'catatan' => 'Pengajuan layanan dibuat.',
                'waktu' => now(),
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'layanan_diajukan',
                'PengajuanLayanan',
                $pengajuan->id_pengajuan_layanan,
                null,
                ['status' => 'Pending', 'layanan' => $layanan->kode],
            );

            return $pengajuan;
        }, 3);

        $notifikasiService->kirim(
            $pengajuan->pemohon,
            'Pengajuan layanan dikirim',
            'Pengajuan layanan Anda telah diterima dan menunggu pemrosesan.',
            route('warga.layanan.show', $pengajuan),
            'layanan_dikirim_'.$pengajuan->id_pengajuan_layanan,
        );
        $notifikasiService->kirimKeKetuaRt(
            'Pengajuan layanan administrasi baru',
            'Ada pengajuan layanan administrasi yang perlu diproses.',
            route('ketua-rt.layanan.show', $pengajuan),
            'layanan_baru_'.$pengajuan->id_pengajuan_layanan,
        );

        return redirect()
            ->route('warga.layanan.show', $pengajuan)
            ->with('status', 'Pengajuan layanan berhasil dikirim.');
    }

    public function show(Request $request, PengajuanLayanan $pengajuan): View
    {
        abort_unless($request->user()?->id_user === $pengajuan->id_pemohon, 403);

        $pengajuan->load([
            'layanan',
            'dokumen',
            'riwayat.user:id_user,nama',
        ]);

        return view('warga.layanan.show', ['pengajuan' => $pengajuan]);
    }

    public function revisi(Request $request, PengajuanLayanan $pengajuan, AuditLogger $auditLogger, NotifikasiService $notifikasiService): RedirectResponse
    {
        abort_unless($request->user()?->id_user === $pengajuan->id_pemohon, 403);

        $validated = $request->validate([
            'keperluan' => ['required', 'string', 'max:500'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($pengajuan, $validated, $request, $auditLogger): void {
            $pengajuanTerkunci = PengajuanLayanan::query()
                ->whereKey($pengajuan->id_pengajuan_layanan)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $pengajuanTerkunci->status === StatusLayanan::Revisi,
                422,
            );

            $pengajuanTerkunci->update([
                'status' => StatusLayanan::Pending,
                'data_pengajuan' => [
                    'keperluan' => $validated['keperluan'],
                    'keterangan' => $validated['keterangan'] ?? null,
                ],
                'catatan_revisi' => null,
            ]);

            foreach ((array) $request->file('dokumen', []) as $dokumen) {
                if (! $dokumen instanceof UploadedFile) {
                    continue;
                }

                $lokasi = 'layanan/'.$pengajuanTerkunci->id_pengajuan_layanan.'/pendukung/'.Str::lower(Str::random(32)).'.'.$dokumen->getClientOriginalExtension();
                Storage::disk('identitas')->putFileAs(
                    dirname($lokasi),
                    $dokumen,
                    basename($lokasi),
                );

                DokumenLayanan::create([
                    'id_pengajuan_layanan' => $pengajuanTerkunci->id_pengajuan_layanan,
                    'jenis' => 'pendukung',
                    'nama_asli' => $dokumen->getClientOriginalName(),
                    'lokasi_berkas' => $lokasi,
                    'mime_type' => $dokumen->getMimeType(),
                    'ukuran' => $dokumen->getSize(),
                    'waktu_unggah' => now(),
                ]);
            }

            RiwayatPengajuanLayanan::create([
                'id_pengajuan_layanan' => $pengajuanTerkunci->id_pengajuan_layanan,
                'id_user' => $request->user()->id_user,
                'status' => StatusLayanan::Pending,
                'catatan' => 'Warga mengirim kembali pengajuan setelah revisi.',
                'waktu' => now(),
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'layanan_dikirim_setelah_revisi',
                'PengajuanLayanan',
                $pengajuanTerkunci->id_pengajuan_layanan,
                ['status' => 'Revisi'],
                ['status' => 'Pending'],
            );
        }, 3);

        $notifikasiService->kirimKeKetuaRt(
            'Pengajuan layanan diperbaiki',
            'Warga telah mengirim kembali pengajuan layanan setelah revisi.',
            route('ketua-rt.layanan.show', $pengajuan),
            'layanan_revisi_kirim_'.$pengajuan->id_pengajuan_layanan,
        );

        return redirect()
            ->route('warga.layanan.show', $pengajuan)
            ->with('status', 'Perbaikan berhasil dikirim dan menunggu pemeriksaan ulang.');
    }

    public function unduh(Request $request, int $idPengajuan, int $idDokumen): StreamedResponse
    {
        $pengajuan = PengajuanLayanan::query()->findOrFail($idPengajuan);
        $dokumen = DokumenLayanan::query()->findOrFail($idDokumen);
        abort_unless($request->user()?->id_user === $pengajuan->id_pemohon, 403);
        abort_unless((int) $dokumen->id_pengajuan_layanan === (int) $pengajuan->id_pengajuan_layanan, 404);
        abort_unless($dokumen->jenis === 'keluaran' && $pengajuan->status === StatusLayanan::Selesai, 403);
        abort_unless(Storage::disk('identitas')->exists($dokumen->lokasi_berkas), 404);

        return Storage::disk('identitas')->download(
            $dokumen->lokasi_berkas,
            $dokumen->nama_asli,
            $dokumen->mime_type ? ['Content-Type' => $dokumen->mime_type] : [],
        );
    }
}

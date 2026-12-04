<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\JenisDokumen;
use App\Enums\JenisPengajuan;
use App\Enums\KategoriLog;
use App\Enums\RoleKk;
use App\Enums\RoleUser;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\DokumenIdentitas;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\KataSandiService;
use App\Services\Nik\NikGuard;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Ocr\OcrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KartuKeluargaController extends Controller
{
    public function create(): View
    {
        return view('kartu-keluarga.create', [
            'wilayah' => Wilayah::query()
                ->where('rt', config('pendataan.wilayah.rt'))
                ->where('rw', config('pendataan.wilayah.rw'))
                ->orderBy('nama_jalan')
                ->orderBy('nomor_rumah')
                ->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'id_wilayah' => [
                'required',
                'integer',
                Rule::exists('wilayah', 'id_wilayah')
                    ->whereNull('deleted_at')
                    ->where('rt', config('pendataan.wilayah.rt'))
                    ->where('rw', config('pendataan.wilayah.rw')),
            ],
            'nomor_kk' => ['nullable', 'digits:16', Rule::unique('kartu_keluarga', 'nomor_kk')],
        ]);

        $kk = DB::transaction(function () use ($data, $auditLogger): KartuKeluarga {
            $wilayah = Wilayah::query()->whereKey($data['id_wilayah'])->lockForUpdate()->firstOrFail();
            $kk = KartuKeluarga::query()->create([
                'nomor_kk' => $data['nomor_kk'] ?? null,
                'id_wilayah' => $wilayah->id_wilayah,
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'kk.dibuat',
                KartuKeluarga::class,
                $kk->id_kk,
                nilaiBaru: [
                    'nomor_kk' => $this->maskerNomorKk($kk->nomor_kk),
                    'id_wilayah' => $kk->id_wilayah,
                ],
            );

            return $kk;
        });

        return redirect()->route('ketua-rt.kk.show', $kk)->with('status', 'Kartu Keluarga berhasil dibuat.');
    }

    public function arsip(): View
    {
        return view('kartu-keluarga.arsip', [
            'daftarKk' => KartuKeluarga::onlyTrashed()
                ->with(['wilayah', 'deletedBy'])
                ->latest('deleted_at')
                ->paginate(20),
        ]);
    }

    public function showArsip(int $idKk): View
    {
        $kartuKeluarga = KartuKeluarga::withTrashed()
            ->with(['wilayah', 'anggota' => fn ($query) => $query->withTrashed(), 'kepalaKeluarga', 'deletedBy'])
            ->findOrFail($idKk);
        abort_unless($kartuKeluarga->trashed(), 404);

        return view('kartu-keluarga.show', [
            'kartuKeluarga' => $kartuKeluarga,
            'daftarKk' => collect(),
            'pengajuanAnggota' => collect(),
            'isArchived' => true,
        ]);
    }

    public function updateNomor(Request $request, int $idKk, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'nomor_kk' => ['nullable', 'digits:16', Rule::unique('kartu_keluarga', 'nomor_kk')->ignore($idKk, 'id_kk')],
            'alasan_perubahan' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($idKk, $data, $auditLogger): void {
            $kk = KartuKeluarga::query()->whereKey($idKk)->lockForUpdate()->firstOrFail();
            $nomorLama = $kk->nomor_kk;
            $nomorBaru = $data['nomor_kk'] ?? null;

            if ($nomorLama === $nomorBaru) {
                return;
            }

            $kk->update(['nomor_kk' => $nomorBaru]);
            $auditLogger->catat(
                KategoriLog::Administratif,
                'kk.nomor_diperbarui',
                KartuKeluarga::class,
                $kk->id_kk,
                ['nomor_kk' => $this->maskerNomorKk($nomorLama)],
                [
                    'nomor_kk' => $this->maskerNomorKk($nomorBaru),
                    'alasan_perubahan_diberikan' => true,
                ],
            );
        });

        return back()->with('status', 'Nomor Kartu Keluarga berhasil diperbarui.');
    }

    public function archive(
        Request $request,
        int $idKk,
        AuditLogger $auditLogger,
        KataSandiService $kataSandiService,
    ): RedirectResponse {
        $data = $request->validate([
            'alasan_arsip' => ['required', Rule::in(['salah_input', 'kk_ganda', 'lainnya'])],
            'catatan_arsip' => ['nullable', 'required_if:alasan_arsip,lainnya', 'string', 'max:500'],
            'kata_sandi_saat_ini' => ['required', 'string', 'max:255'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if (! $kataSandiService->verifikasiSaatIni($user, $data['kata_sandi_saat_ini'])) {
            throw ValidationException::withMessages(['kata_sandi_saat_ini' => 'Konfirmasi kata sandi tidak sesuai.']);
        }

        DB::transaction(function () use ($idKk, $data, $user, $auditLogger): void {
            $kk = KartuKeluarga::query()->whereKey($idKk)->lockForUpdate()->firstOrFail();
            $anggotaAktif = Penduduk::query()
                ->where('id_kk', $kk->id_kk)
                ->lockForUpdate()
                ->first(['id_penduduk']);
            $pengajuanAktif = PengajuanPendataan::query()
                ->whereIn('status', [StatusPengajuan::Pending->value, StatusPengajuan::Revisi->value])
                ->where(static function ($query) use ($kk): void {
                    $query->where('id_kk_target', $kk->id_kk)
                        ->orWhereHas('dataUsulan', static fn ($usulan) => $usulan->where('kk_tujuan', $kk->id_kk));
                })
                ->lockForUpdate()
                ->first(['id_pengajuan']);

            if ($anggotaAktif !== null || $pengajuanAktif !== null) {
                throw ValidationException::withMessages([
                    'kartu_keluarga' => 'KK hanya dapat diarsipkan jika tidak memiliki anggota aktif atau pengajuan yang masih berjalan.',
                ]);
            }

            $kk->forceFill([
                'deleted_by' => $user->id_user,
                'deletion_reason' => $data['alasan_arsip'],
                'deletion_note' => $data['catatan_arsip'] ?? null,
            ])->save();
            $kk->delete();

            $auditLogger->catat(
                KategoriLog::Administratif,
                'kk.diarsipkan',
                KartuKeluarga::class,
                $kk->id_kk,
                ['nomor_kk' => $this->maskerNomorKk($kk->nomor_kk)],
                [
                    'hasil' => 'soft_deleted',
                    'alasan' => $data['alasan_arsip'],
                ],
            );
        });

        return redirect()->route('ketua-rt.kk.arsip')->with('status', 'KK berhasil diarsipkan. Data historis tetap tersimpan.');
    }

    public function showAdmin(Request $request, KartuKeluarga $kartuKeluarga): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && in_array($user->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        $kartuKeluarga->load([
            'wilayah',
            'anggota' => fn ($query) => $query->orderBy('role_kk')->orderBy('nama_lengkap'),
            'kepalaKeluarga',
        ]);

        $daftarKk = $user->role_user === RoleUser::KetuaRT
            ? KartuKeluarga::query()->whereKeyNot($kartuKeluarga->id_kk)->orderBy('nomor_kk')->get()
            : collect();
        $pengajuanAnggota = PengajuanPendataan::query()
            ->where('id_kk_target', $kartuKeluarga->id_kk)
            ->where('jenis_pengajuan', JenisPengajuan::TambahAnggota)
            ->with('dataUsulan')
            ->latest('tanggal_pengajuan')
            ->limit(20)
            ->get();

        return view('kartu-keluarga.show', [
            'kartuKeluarga' => $kartuKeluarga,
            'daftarKk' => $daftarKk,
            'pengajuanAnggota' => $pengajuanAnggota,
            'isArchived' => false,
            'isAdminView' => true,
        ]);
    }

    public function show(Request $request, KartuKeluarga $kartuKeluarga): View
    {
        $this->otorisasiKk($request, $kartuKeluarga);

        $kartuKeluarga->load([
            'wilayah',
            'anggota' => fn ($query) => $query->orderBy('role_kk')->orderBy('nama_lengkap'),
            'kepalaKeluarga',
        ]);

        $daftarKk = $request->user()?->role_user->value === 'KetuaRT'
            ? KartuKeluarga::query()->whereKeyNot($kartuKeluarga->id_kk)->orderBy('nomor_kk')->get()
            : collect();

        $pengajuanAnggota = PengajuanPendataan::query()
            ->where('id_kk_target', $kartuKeluarga->id_kk)
            ->where('jenis_pengajuan', JenisPengajuan::TambahAnggota)
            ->with('dataUsulan')
            ->latest('tanggal_pengajuan')
            ->limit(20)
            ->get();

        return view('kartu-keluarga.show', [
            'kartuKeluarga' => $kartuKeluarga,
            'daftarKk' => $daftarKk,
            'pengajuanAnggota' => $pengajuanAnggota,
            'isArchived' => false,
            'isAdminView' => false,
        ]);
    }

    public function createAnggota(Request $request, KartuKeluarga $kartuKeluarga, OcrService $ocrService): View
    {
        $this->otorisasiKk($request, $kartuKeluarga);

        $kartuKeluarga->load(['wilayah', 'kepalaKeluarga']);

        return view('kartu-keluarga.tambah-anggota', [
            'kartuKeluarga' => $kartuKeluarga,
            'keadaanOcr' => $ocrService->keadaanSaatIni(),
        ]);
    }

    public function storeAnggota(
        Request $request,
        KartuKeluarga $kartuKeluarga,
        NikGuard $nikGuard,
        OcrService $ocrService,
        NotifikasiService $notifikasiService,
    ): RedirectResponse {
        $this->otorisasiKk($request, $kartuKeluarga);

        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:1900-01-01'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'status_perkawinan' => ['required', 'in:Belum Kawin,Kawin,Cerai Hidup,Cerai Mati'],
            'status_hunian' => ['required', 'in:Tetap,Kontrak,Kos'],
            'role_kk' => ['required', 'in:Anggota'],
            'alamat_lengkap' => ['nullable', 'string', 'max:1000'],
        ]);

        $pengajuan = $nikGuard->dengan((string) $validated['nik'], function (string $nik) use (
            $request,
            $kartuKeluarga,
            $validated,
            $ocrService,
        ): PengajuanPendataan {
            return DB::transaction(function () use ($request, $kartuKeluarga, $validated, $nik, $ocrService): PengajuanPendataan {
                $kkTerkunci = KartuKeluarga::query()->whereKey($kartuKeluarga->id_kk)->lockForUpdate()->firstOrFail();
                app(NikGuard::class)->pastikanBelumAda($nik);

                $pengajuan = PengajuanPendataan::create([
                    'jenis_pengajuan' => JenisPengajuan::TambahAnggota,
                    'status' => StatusPengajuan::Pending,
                    'tanggal_pengajuan' => now(),
                    'id_user' => $request->user()->id_user,
                    'id_kk_target' => $kkTerkunci->id_kk,
                    'nik_aktif' => $nik,
                ]);
                $pengajuan->update([
                    'kode_pengajuan' => 'PD-'.$pengajuan->tanggal_pengajuan->format('Y').'-'.str_pad(
                        (string) $pengajuan->id_pengajuan,
                        5,
                        '0',
                        STR_PAD_LEFT,
                    ),
                ]);

                DataUsulan::create([
                    'id_pengajuan' => $pengajuan->id_pengajuan,
                    'nik' => $nik,
                    'nama_lengkap_usulan' => $validated['nama_lengkap'],
                    'tempat_lahir_usulan' => $validated['tempat_lahir'],
                    'tanggal_lahir_usulan' => $validated['tanggal_lahir'],
                    'jenis_kelamin_usulan' => $validated['jenis_kelamin'],
                    'status_perkawinan_usulan' => $validated['status_perkawinan'],
                    'status_hunian' => $validated['status_hunian'],
                    'kk_tujuan' => $kkTerkunci->id_kk,
                    'wilayah_usulan' => $kkTerkunci->id_wilayah,
                    'role_kk_usulan' => RoleKk::Anggota,
                    'alamat_lengkap' => $validated['alamat_lengkap'] ?? null,
                ]);

                $keadaanOcr = $ocrService->keadaanSaatIni();
                $tokenOcr = is_array($keadaanOcr) ? ($keadaanOcr['token'] ?? null) : null;
                $jenisOcr = is_array($keadaanOcr) ? ($keadaanOcr['jenis_dokumen'] ?? null) : null;

                if (is_string($tokenOcr) && is_string($jenisOcr) && JenisDokumen::tryFrom($jenisOcr)) {
                    $lokasiSementara = 'tmp/'.$tokenOcr.'.jpg';
                    if (Storage::disk('identitas')->exists($lokasiSementara)) {
                        $lokasiFinal = 'dokumen/'.$pengajuan->id_pengajuan.'/'.Str::lower(Str::random(32)).'.jpg';
                        Storage::disk('identitas')->copy($lokasiSementara, $lokasiFinal);
                        DokumenIdentitas::create([
                            'id_pengajuan' => $pengajuan->id_pengajuan,
                            'jenis_dokumen' => JenisDokumen::from($jenisOcr),
                            'nomor_dokumen' => is_string($keadaanOcr['nomor_dokumen'] ?? null)
                                ? $keadaanOcr['nomor_dokumen']
                                : null,
                            'lokasi_berkas' => $lokasiFinal,
                            'waktu_unggah' => now(),
                        ]);
                        $ocrService->lupakan();
                    }
                }

                return $pengajuan;
            });
        });

        $notifikasiService->kirim(
            $request->user(),
            'Pengajuan anggota KK dikirim',
            'Pengajuan penambahan anggota menunggu validasi petugas administrasi.',
            route('pendataan.status', $pengajuan),
            'anggota_kk_'.$pengajuan->id_pengajuan,
        );
        $notifikasiService->kirimKeKetuaRt(
            'Pengajuan penambahan anggota KK',
            'Ada pengajuan penambahan anggota yang perlu ditinjau.',
            route('pendataan.status', $pengajuan),
            'anggota_kk_baru_'.$pengajuan->id_pengajuan,
        );

        return redirect()
            ->route($request->user()->role_user->value === 'KetuaRT'
                ? 'ketua-rt.kk.show'
                : 'warga.kk.show', $kartuKeluarga)
            ->with('status', 'Pengajuan penambahan anggota berhasil dikirim. Menunggu validasi petugas administrasi.');
    }

    public function keluarkanAnggota(Request $request, int $idKk, int $idPenduduk, AuditLogger $auditLogger): RedirectResponse
    {
        return $this->pindahkanAnggota($request, $idKk, $idPenduduk, $auditLogger);
    }

    public function pindahkanAnggota(Request $request, int $idKk, int $idPenduduk, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->role_user->value === 'KetuaRT', 403);
        $kartuKeluarga = KartuKeluarga::query()->findOrFail($idKk);
        $penduduk = Penduduk::query()->findOrFail($idPenduduk);

        $validated = $request->validate([
            'id_kk_tujuan' => ['required'],
            'nomor_kk_baru' => ['nullable', 'digits:16', Rule::unique('kartu_keluarga', 'nomor_kk')],
        ]);

        $idKkTujuan = (string) $validated['id_kk_tujuan'];
        abort_unless($idKkTujuan === 'baru' || ctype_digit($idKkTujuan), 422);
        $kkTujuan = $idKkTujuan !== 'baru'
            ? KartuKeluarga::query()->findOrFail((int) $idKkTujuan)
            : null;
        abort_unless((int) $penduduk->id_kk === (int) $kartuKeluarga->id_kk, 404);
        abort_unless($penduduk->role_kk !== RoleKk::KepalaKeluarga, 422);
        abort_unless($kkTujuan === null || (int) $kkTujuan->id_kk !== (int) $kartuKeluarga->id_kk, 422);

        DB::transaction(function () use ($kartuKeluarga, $penduduk, $kkTujuan, $validated, $auditLogger): void {
            $kkAsal = KartuKeluarga::query()->whereKey($kartuKeluarga->id_kk)->lockForUpdate()->firstOrFail();
            $kkTujuanTerkunci = $kkTujuan
                ? KartuKeluarga::query()->whereKey($kkTujuan->id_kk)->lockForUpdate()->firstOrFail()
                : KartuKeluarga::query()->create([
                    'nomor_kk' => $validated['nomor_kk_baru'] ?? null,
                    'id_wilayah' => $kkAsal->id_wilayah,
                ]);
            $pendudukTerkunci = Penduduk::query()->whereKey($penduduk->id_penduduk)->lockForUpdate()->firstOrFail();
            abort_unless((int) $pendudukTerkunci->id_kk === (int) $kkAsal->id_kk, 404);
            abort_unless($pendudukTerkunci->role_kk !== RoleKk::KepalaKeluarga, 422);
            $idKkAsal = $pendudukTerkunci->id_kk;
            $pendudukTerkunci->update([
                'id_kk' => $kkTujuanTerkunci->id_kk,
                'role_kk' => RoleKk::Anggota,
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'kk.anggota_dipindahkan',
                'Penduduk',
                $pendudukTerkunci->id_penduduk,
                ['id_kk' => $idKkAsal, 'role_kk' => RoleKk::Anggota->value],
                ['id_kk' => $kkTujuanTerkunci->id_kk, 'role_kk' => RoleKk::Anggota->value],
            );
        });

        return back()->with('status', 'Anggota berhasil dipindahkan ke KK tujuan.');
    }

    public function tetapkanKepala(Request $request, int $idKk, int $idPenduduk, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->role_user->value === 'KetuaRT', 403);
        $kartuKeluarga = KartuKeluarga::query()->findOrFail($idKk);
        $penduduk = Penduduk::query()->findOrFail($idPenduduk);
        abort_unless((int) $penduduk->id_kk === (int) $kartuKeluarga->id_kk, 404);
        abort_unless($penduduk->role_kk !== RoleKk::KepalaKeluarga, 422);

        DB::transaction(function () use ($kartuKeluarga, $penduduk, $auditLogger): void {
            KartuKeluarga::query()
                ->whereKey($kartuKeluarga->id_kk)
                ->lockForUpdate()
                ->firstOrFail();

            $idKepalaSebelumnya = Penduduk::query()
                ->where('id_kk', $kartuKeluarga->id_kk)
                ->where('role_kk', RoleKk::KepalaKeluarga)
                ->lockForUpdate()
                ->value('id_penduduk');

            Penduduk::query()
                ->where('id_kk', $kartuKeluarga->id_kk)
                ->lockForUpdate()
                ->update(['role_kk' => RoleKk::Anggota]);

            $pendudukTerkunci = Penduduk::query()->whereKey($penduduk->id_penduduk)->lockForUpdate()->firstOrFail();
            $pendudukTerkunci->update(['role_kk' => RoleKk::KepalaKeluarga]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'kk.kepala_diubah',
                'KartuKeluarga',
                $kartuKeluarga->id_kk,
                ['id_penduduk' => $idKepalaSebelumnya],
                ['id_penduduk' => $pendudukTerkunci->id_penduduk],
            );
        });

        return back()->with('status', 'Kepala keluarga berhasil diperbarui.');
    }

    private function maskerNomorKk(?string $nomor): ?string
    {
        return $nomor === null ? null : substr($nomor, 0, 4).str_repeat('*', max(0, strlen($nomor) - 4));
    }

    private function otorisasiKk(Request $request, KartuKeluarga $kartuKeluarga): void
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if ($user->role_user->value === 'KetuaRT') {
            return;
        }

        $user->loadMissing('penduduk');
        abort_unless(
            $user->penduduk?->role_kk === RoleKk::KepalaKeluarga
                && (int) $user->penduduk->id_kk === (int) $kartuKeluarga->id_kk,
            403,
        );
    }
}

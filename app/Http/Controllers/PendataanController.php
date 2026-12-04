<?php

namespace App\Http\Controllers;

use App\Enums\JenisDokumen;
use App\Enums\JenisPengajuan;
use App\Enums\KategoriLog;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\DokumenIdentitas;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\RevisiPengajuan;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\Audit\AuditLogger;
use App\Services\Nik\DokumenIdentitasGuard;
use App\Services\Nik\NikGuard;
use App\Services\Notifikasi\NotifikasiService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PendataanController extends Controller
{
    public function create(Request $request): View
    {
        $alamatDipilih = $request->integer('alamat') ?: null;
        $alamat = $alamatDipilih
            ? Wilayah::query()->findOrFail($alamatDipilih)
            : null;

        $daftarKK = $alamat
            ? KartuKeluarga::query()
                ->where('id_wilayah', $alamat->id_wilayah)
                ->orderBy('nomor_kk')
                ->get()
            : collect();

        return view('pendataan.create', [
            'daftarAlamat' => Wilayah::query()->orderBy('nama_jalan')->orderBy('nomor_rumah')->get(),
            'alamatDipilih' => $alamat,
            'daftarKK' => $daftarKK,
        ]);
    }

    public function store(
        Request $request,
        NikGuard $nikGuard,
        DokumenIdentitasGuard $dokumenGuard,
        NotifikasiService $notifikasiService,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless($user->id_penduduk === null, 422, 'Akun ini sudah terhubung dengan data penduduk.');

        $validated = $request->validate([
            'id_wilayah' => ['required', 'integer', Rule::exists('wilayah', 'id_wilayah')->whereNull('deleted_at')],
            'pilihan_kk' => ['nullable', 'required_if:status_hunian,Tetap', 'in:baru,existing'],
            'id_kk' => ['nullable', 'integer', 'required_if:pilihan_kk,existing', Rule::exists('kartu_keluarga', 'id_kk')->whereNull('deleted_at')],
            'nomor_kk' => ['nullable', 'digits:16'],
            'nik' => ['nullable', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'status_perkawinan' => ['required', 'in:Belum Kawin,Kawin,Cerai Hidup,Cerai Mati'],
            'status_hunian' => ['required', 'in:Tetap,Kontrak,Kos'],
            'kategori_penghuni' => ['nullable', 'in:Mahasiswa,Pekerja'],
            'role_kk' => ['nullable', 'required_if:status_hunian,Tetap', 'in:KepalaKeluarga,Anggota'],
            'kampus' => ['nullable', 'string', 'max:150'],
            'keterangan_kamar' => ['nullable', 'string', 'max:100'],
            'golongan_darah' => ['nullable', 'in:A,B,AB,O,-'],
            'kewarganegaraan' => ['nullable', 'in:WNI,WNA'],
            'berlaku_sampai' => ['nullable', 'date'],
            'nim' => ['nullable', 'string', 'max:20'],
            'nomor_sim' => ['nullable', 'string', 'max:50'],
            'jurusan' => ['nullable', 'string', 'max:150'],
            'alamat_lengkap' => ['nullable', 'string'],
            'alamat_kartu' => ['nullable', 'string'],
            'program_studi' => ['nullable', 'string', 'max:150'],
            'pekerjaan' => ['nullable', 'string', 'max:150'],
            'organisasi_perusahaan' => ['nullable', 'string', 'max:150'],
        ]);

        $wilayah = Wilayah::query()->whereKey($validated['id_wilayah'])->firstOrFail();

        if (($validated['pilihan_kk'] ?? null) === 'existing') {
            $kk = KartuKeluarga::query()
                ->whereKey($validated['id_kk'])
                ->where('id_wilayah', $wilayah->id_wilayah)
                ->firstOrFail();

            $jenis = JenisPengajuan::TambahAnggota;
            $kkTarget = $kk->id_kk;
        } elseif (($validated['pilihan_kk'] ?? null) === 'baru') {
            $jenis = JenisPengajuan::TambahKK;
            $kkTarget = null;
        } else {
            $jenis = JenisPengajuan::PendataanAwal;
            $kkTarget = null;
        }

        $buatPengajuan = function () use ($validated, $wilayah, $jenis, $kkTarget): PengajuanPendataan {
            return DB::transaction(function () use ($validated, $wilayah, $jenis, $kkTarget): PengajuanPendataan {
                $wilayahTerkunci = Wilayah::query()
                    ->whereKey($wilayah->id_wilayah)
                    ->lockForUpdate()
                    ->firstOrFail();
                if ($kkTarget !== null) {
                    KartuKeluarga::query()->whereKey($kkTarget)->lockForUpdate()->firstOrFail();
                }
                $pengajuan = PengajuanPendataan::create([
                    'jenis_pengajuan' => $jenis,
                    'status' => StatusPengajuan::Pending,
                    'tanggal_pengajuan' => now(),
                    'id_user' => auth()->id(),
                    'id_kk_target' => $kkTarget,
                    'nik_aktif' => in_array($jenis, [JenisPengajuan::PendataanAwal, JenisPengajuan::TambahAnggota], true)
                        ? $validated['nik']
                        : null,
                ]);

                DataUsulan::create([
                    'id_pengajuan' => $pengajuan->id_pengajuan,
                    'nik' => $validated['nik'],
                    'nama_lengkap_usulan' => $validated['nama_lengkap'],
                    'tempat_lahir_usulan' => $validated['tempat_lahir'],
                    'tanggal_lahir_usulan' => $validated['tanggal_lahir'],
                    'jenis_kelamin_usulan' => $validated['jenis_kelamin'],
                    'status_perkawinan_usulan' => $validated['status_perkawinan'],
                    'status_hunian' => $validated['status_hunian'],
                    'kampus_usulan' => $validated['kampus'] ?? null,
                    'keterangan_kamar_usulan' => $validated['keterangan_kamar'] ?? null,
                    'kk_tujuan' => $kkTarget,
                    'wilayah_usulan' => $wilayahTerkunci->id_wilayah,
                    'role_kk_usulan' => $validated['role_kk'],
                    'nomor_kk_usulan' => $validated['nomor_kk'] ?? null,
                    'golongan_darah' => $validated['golongan_darah'] ?? null,
                    'kewarganegaraan' => $validated['kewarganegaraan'] ?? null,
                    'berlaku_sampai' => $validated['berlaku_sampai'] ?? null,
                    'nim' => $validated['nim'] ?? null,
                    'nomor_sim' => $validated['nomor_sim'] ?? null,
                    'jurusan' => $validated['jurusan'] ?? null,
                    'alamat_lengkap' => $validated['alamat_lengkap'] ?? null,
                    'alamat_kartu' => $validated['alamat_kartu'] ?? null,
                    'kategori_penghuni' => $validated['kategori_penghuni'] ?? null,
                    'program_studi' => $validated['program_studi'] ?? null,
                    'pekerjaan' => $validated['pekerjaan'] ?? null,
                    'organisasi_perusahaan' => $validated['organisasi_perusahaan'] ?? null,
                ]);

                return $pengajuan;
            });
        };

        $jenisDokumen = null;
        $nomorDokumen = null;
        if (is_string($validated['nik'] ?? null) && $validated['nik'] !== '') {
            $jenisDokumen = JenisDokumen::KTP;
            $nomorDokumen = $validated['nik'];
        } elseif (is_string($validated['nomor_sim'] ?? null) && $validated['nomor_sim'] !== '') {
            $jenisDokumen = JenisDokumen::SIM;
            $nomorDokumen = $validated['nomor_sim'];
        } elseif (is_string($validated['nim'] ?? null) && $validated['nim'] !== '') {
            $jenisDokumen = JenisDokumen::KTM;
            $nomorDokumen = $validated['nim'];
        }

        $simpanDenganGuard = function () use (
            $jenisDokumen,
            $nomorDokumen,
            $nikGuard,
            $dokumenGuard,
            $buatPengajuan,
        ): PengajuanPendataan {
            if (! $jenisDokumen instanceof JenisDokumen) {
                return $buatPengajuan();
            }

            if ($jenisDokumen === JenisDokumen::KTP) {
                return $nikGuard->dengan($nomorDokumen, function () use ($nikGuard, $nomorDokumen, $buatPengajuan): PengajuanPendataan {
                    $nikGuard->pastikanBelumAda($nomorDokumen);

                    return $buatPengajuan();
                });
            }

            return $dokumenGuard->dengan($jenisDokumen, $nomorDokumen, function () use ($dokumenGuard, $jenisDokumen, $nomorDokumen, $buatPengajuan): PengajuanPendataan {
                $dokumenGuard->pastikanBelumAda($jenisDokumen, $nomorDokumen);

                return $buatPengajuan();
            });
        };

        $pengajuan = $simpanDenganGuard();

        $notifikasiService->kirim(
            $pengajuan->pembuat,
            'Pengajuan pendataan dikirim',
            'Pengajuan Anda telah diterima dan menunggu validasi Ketua RT.',
            route('pendataan.status', $pengajuan),
            'pendataan_dikirim_'.$pengajuan->id_pengajuan,
        );
        $notifikasiService->kirimKeKetuaRt(
            'Pengajuan pendataan baru',
            'Ada pengajuan pendataan yang perlu ditinjau.',
            route('pendataan.status', $pengajuan),
            'pendataan_baru_'.$pengajuan->id_pengajuan,
        );

        return redirect()
            ->route('pendataan.status', $pengajuan)
            ->with('success', 'Pengajuan pendataan berhasil dikirim dan menunggu validasi Ketua RT.');
    }

    public function status(PengajuanPendataan $pengajuan, AuditLogger $auditLogger): View
    {
        $user = auth()->user();
        $pengelola = in_array($user?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true);
        abort_unless(auth()->id() === $pengajuan->id_user || $pengelola, 403);

        $pengajuan->load([
            'dataUsulan',
            'kkTarget',
            'pembuat',
            'dokumen',
            'revisi.validator',
        ]);

        if ($user instanceof User && $user->role_user === RoleUser::Sekretaris) {
            $auditLogger->catat(
                KategoriLog::Keamanan,
                'sekretaris.melihat_pengajuan_pendataan',
                'PengajuanPendataan',
                $pengajuan->id_pengajuan,
                nilaiBaru: ['hasil' => 'akses_diberikan'],
                aktor: $user,
            );
        }

        return view('pendataan.status', ['pengajuan' => $pengajuan]);
    }

    public function unduhDokumen(Request $request, int $idPengajuan, int $idDokumen, AuditLogger $auditLogger): StreamedResponse
    {
        $aktor = $request->user();
        abort_unless($aktor instanceof User && in_array($aktor->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        $pengajuan = PengajuanPendataan::query()->findOrFail($idPengajuan);
        $dokumen = DokumenIdentitas::query()
            ->where('id_pengajuan', $pengajuan->id_pengajuan)
            ->whereKey($idDokumen)
            ->firstOrFail();
        abort_unless(Storage::disk('identitas')->exists($dokumen->lokasi_berkas), 404);

        $auditLogger->catat(
            KategoriLog::Keamanan,
            'dokumen_identitas.diunduh',
            'DokumenIdentitas',
            $dokumen->id_dokumen,
            nilaiBaru: [
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'jenis_dokumen' => $dokumen->jenis_dokumen->value,
            ],
            aktor: $aktor,
        );

        return Storage::disk('identitas')->download($dokumen->lokasi_berkas);
    }

    public function approve(PengajuanPendataan $pengajuan, NikGuard $nikGuard, AuditLogger $auditLogger, NotifikasiService $notifikasiService): RedirectResponse
    {
        abort_unless(in_array(auth()->user()?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        try {
            DB::transaction(function () use ($pengajuan, $nikGuard, $auditLogger): void {
                $pengajuanTerkunci = PengajuanPendataan::query()
                    ->whereKey($pengajuan->id_pengajuan)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($pengajuanTerkunci->id_user !== auth()->id(), 403);
                abort_unless(in_array($pengajuanTerkunci->status->value, [
                    StatusPengajuan::Pending->value,
                    StatusPengajuan::Revisi->value,
                ], true), 422);

                if ($pengajuanTerkunci->id_penduduk_target !== null) {
                    abort(422, 'Pengajuan ini sudah memiliki penduduk atau telah diproses.');
                }

                $usulan = $pengajuanTerkunci->dataUsulan()->firstOrFail();
                $nikGuard->pastikanBelumAda(
                    $usulan->nik,
                    kecualikanIdPengajuan: $pengajuanTerkunci->id_pengajuan,
                );

                $idKK = $pengajuanTerkunci->kkTarget?->id_kk;
                if (! $idKK) {
                    $kk = KartuKeluarga::create([
                        'nomor_kk' => $usulan->nomor_kk_usulan,
                        'id_wilayah' => $usulan->wilayah_usulan,
                    ]);
                    $idKK = $kk->id_kk;
                }

                $penduduk = Penduduk::create([
                    'nik' => $usulan->nik,
                    'nama_lengkap' => $usulan->nama_lengkap_usulan,
                    'tempat_lahir' => $usulan->tempat_lahir_usulan,
                    'tanggal_lahir' => $usulan->tanggal_lahir_usulan,
                    'jenis_kelamin' => $usulan->jenis_kelamin_usulan,
                    'status_perkawinan' => $usulan->status_perkawinan_usulan,
                    'status_hunian' => $usulan->status_hunian,
                    'role_kk' => $usulan->role_kk_usulan,
                    'kampus' => $usulan->kampus_usulan,
                    'keterangan_kamar' => $usulan->keterangan_kamar_usulan,
                    'id_kk' => $idKK,
                    'golongan_darah' => $usulan->golongan_darah,
                    'kewarganegaraan' => $usulan->kewarganegaraan,
                    'berlaku_sampai' => $usulan->berlaku_sampai,
                    'nim' => $usulan->nim,
                    'nomor_sim' => $usulan->nomor_sim,
                    'jurusan' => $usulan->jurusan,
                    'alamat_lengkap' => $usulan->alamat_lengkap,
                    'alamat_kartu' => $usulan->alamat_kartu,
                    'kategori_penghuni' => $usulan->kategori_penghuni,
                    'program_studi' => $usulan->program_studi,
                    'pekerjaan' => $usulan->pekerjaan,
                    'organisasi_perusahaan' => $usulan->organisasi_perusahaan,
                ]);

                $pembuat = $pengajuanTerkunci->pembuat()->first();
                if (
                    $pembuat instanceof User
                    && $pembuat->role_user === RoleUser::Warga
                    && $pembuat->id_penduduk === null
                ) {
                    $pembuat->update([
                        'id_penduduk' => $penduduk->id_penduduk,
                        'status_aktif' => StatusAkun::Aktif,
                    ]);
                }
                $pengajuanTerkunci->update([
                    'status' => StatusPengajuan::Disetujui,
                    'tanggal_validasi' => now(),
                    'id_validator' => auth()->id(),
                    'id_penduduk_target' => $penduduk->id_penduduk,
                    'nik_aktif' => null,
                    'access_token_revoked_at' => now(),
                ]);

                $auditLogger->catat(
                    KategoriLog::Pengajuan,
                    'pengajuan_disetujui',
                    'PengajuanPendataan',
                    $pengajuanTerkunci->id_pengajuan,
                    ['status' => 'Pending'],
                    ['status' => 'Disetujui', 'id_penduduk' => $penduduk->id_penduduk],
                );
            }, 3);
        } catch (QueryException $exception) {
            $mapped = NikGuard::petakanPelanggaranUnique($exception);
            if ($mapped !== null) {
                throw $mapped;
            }

            throw $exception;
        }

        $pengajuan->refresh();
        $notifikasiService->kirim(
            $pengajuan->pembuat,
            'Pengajuan pendataan disetujui',
            'Pengajuan Anda telah disetujui dan menjadi data penduduk resmi.',
            route('pendataan.status', $pengajuan),
            'pendataan_disetujui_'.$pengajuan->id_pengajuan,
        );

        return back()->with('success', 'Pengajuan telah disetujui dan menjadi data penduduk resmi.');
    }

    public function requestRevision(PengajuanPendataan $pengajuan, Request $request, AuditLogger $auditLogger, NotifikasiService $notifikasiService): RedirectResponse
    {
        abort_unless(in_array(auth()->user()?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        $validated = $request->validate([
            'catatan_revisi' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($pengajuan, $validated, $auditLogger): void {
            $pengajuanTerkunci = PengajuanPendataan::query()
                ->whereKey($pengajuan->id_pengajuan)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($pengajuanTerkunci->id_user !== auth()->id(), 403);
            abort_unless($pengajuanTerkunci->status === StatusPengajuan::Pending, 422);

            $sebelum = $pengajuanTerkunci->dataUsulan?->only([
                'nik', 'nama_lengkap_usulan', 'tempat_lahir_usulan',
                'tanggal_lahir_usulan', 'jenis_kelamin_usulan',
                'status_perkawinan_usulan', 'status_hunian', 'alamat_lengkap',
            ]) ?? [];

            $pengajuanTerkunci->update([
                'status' => StatusPengajuan::Revisi,
                'catatan_revisi' => $validated['catatan_revisi'],
                'id_validator' => auth()->id(),
            ]);

            RevisiPengajuan::create([
                'id_pengajuan' => $pengajuanTerkunci->id_pengajuan,
                'id_validator' => auth()->id(),
                'catatan' => $validated['catatan_revisi'],
                'data_sebelum' => $sebelum,
                'data_sesudah' => null,
                'diajukan_pada' => now(),
                'diselesaikan_pada' => null,
            ]);

            $auditLogger->catat(
                KategoriLog::Pengajuan,
                'pengajuan_diminta_revisi',
                'PengajuanPendataan',
                $pengajuanTerkunci->id_pengajuan,
                ['status' => 'Pending'],
                ['status' => 'Revisi', 'catatan_revisi' => $validated['catatan_revisi']],
            );
        }, 3);

        $pengajuan->refresh();
        $notifikasiService->kirim(
            $pengajuan->pembuat,
            'Pengajuan pendataan memerlukan revisi',
            'Petugas administrasi meminta perbaikan pada pengajuan Anda.',
            route('pendataan.status', $pengajuan),
            'pendataan_revisi_'.$pengajuan->id_pengajuan,
        );

        return back()->with('success', 'Pengajuan dikembalikan untuk revisi.');
    }

    public function reject(PengajuanPendataan $pengajuan, Request $request, AuditLogger $auditLogger, NotifikasiService $notifikasiService): RedirectResponse
    {
        abort_unless(in_array(auth()->user()?->role_user, [RoleUser::KetuaRT, RoleUser::Sekretaris], true), 403);

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($pengajuan, $validated, $auditLogger): void {
            $pengajuanTerkunci = PengajuanPendataan::query()
                ->whereKey($pengajuan->id_pengajuan)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($pengajuanTerkunci->id_user !== auth()->id(), 403);
            abort_unless(in_array($pengajuanTerkunci->status->value, [
                StatusPengajuan::Pending->value,
                StatusPengajuan::Revisi->value,
            ], true), 422);

            $pengajuanTerkunci->update([
                'status' => StatusPengajuan::Ditolak,
                'alasan_penolakan' => $validated['alasan_penolakan'],
                'tanggal_validasi' => now(),
                'id_validator' => auth()->id(),
                'access_token_revoked_at' => now(),
                'nik_aktif' => null,
            ]);

            $pengajuanTerkunci->pembuat()->update([
                'status_aktif' => StatusAkun::Nonaktif,
            ]);

            $auditLogger->catat(
                KategoriLog::Pengajuan,
                'pengajuan_ditolak',
                'PengajuanPendataan',
                $pengajuanTerkunci->id_pengajuan,
                ['status' => $pengajuanTerkunci->getOriginal('status')],
                ['status' => 'Ditolak', 'alasan_penolakan' => $validated['alasan_penolakan']],
            );
        }, 3);

        $pengajuan->refresh();
        $notifikasiService->kirim(
            $pengajuan->pembuat,
            'Pengajuan pendataan ditolak',
            'Pengajuan Anda ditolak. Periksa alasan penolakan pada detail pengajuan.',
            route('pendataan.status', $pengajuan),
            'pendataan_ditolak_'.$pengajuan->id_pengajuan,
        );

        return back()->with('success', 'Pengajuan ditolak.');
    }
}

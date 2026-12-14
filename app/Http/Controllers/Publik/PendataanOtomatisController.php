<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publik;

use App\Enums\JenisDokumen;
use App\Enums\JenisPengajuan;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\DokumenIdentitas;
use App\Models\KartuKeluarga;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\Nik\DokumenIdentitasGuard;
use App\Services\Nik\NikGuard;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Ocr\OcrService;
use App\Services\Pendataan\DataUsulanService;
use App\Support\AlamatKtpBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PendataanOtomatisController extends Controller
{
    public function create(): View
    {
        $alamatDipilih = session('pendataan_otomatis.id_wilayah')
            ? Wilayah::query()->whereKey(session('pendataan_otomatis.id_wilayah'))->first()
            : null;

        return view('publik.pendataan-otomatis', [
            'daftarAlamat' => Wilayah::query()->orderBy('nama_jalan')->orderBy('nomor_rumah')->get(),
            'alamatDipilih' => $alamatDipilih,
            'daftarKK' => $alamatDipilih
                ? KartuKeluarga::query()->where('id_wilayah', $alamatDipilih->id_wilayah)->with('anggota')->orderBy('nomor_kk')->get()
                : collect(),
            'pilihan' => session('pendataan_otomatis.pilihan_kk'),
            'statusHunian' => session('pendataan_otomatis.status_hunian'),
            'kategoriPenghuni' => session('pendataan_otomatis.kategori_penghuni'),
            'kkDipilih' => session('pendataan_otomatis.id_kk')
                ? KartuKeluarga::query()->find(session('pendataan_otomatis.id_kk'))
                : null,
        ]);
    }

    public function kembaliKeAlamat(Request $request): RedirectResponse
    {
        $request->session()->forget('pendataan_otomatis');

        return redirect()->route('pendataan-otomatis.create');
    }

    public function kembaliKeStatusHunian(Request $request): RedirectResponse
    {
        $wizard = (array) session('pendataan_otomatis', []);
        unset($wizard['status_hunian'], $wizard['kategori_penghuni'], $wizard['pilihan_kk'], $wizard['id_kk'], $wizard['konfirmasi']);
        $request->session()->put('pendataan_otomatis', $wizard);

        return redirect()->route('pendataan-otomatis.create');
    }

    public function kembaliKeKk(Request $request): RedirectResponse
    {
        $wizard = (array) session('pendataan_otomatis', []);
        unset($wizard['pilihan_kk'], $wizard['id_kk'], $wizard['konfirmasi']);
        $request->session()->put('pendataan_otomatis', $wizard);

        return redirect()->route('pendataan-otomatis.create');
    }

    public function kembaliKeKonfirmasi(Request $request): RedirectResponse
    {
        $wizard = (array) session('pendataan_otomatis', []);
        unset($wizard['konfirmasi']);
        $request->session()->put('pendataan_otomatis', $wizard);

        return redirect()->route('pendataan-otomatis.create');
    }

    public function pilihAlamat(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_wilayah' => ['required', 'integer', Rule::exists('wilayah', 'id_wilayah')->whereNull('deleted_at')],
        ]);

        $request->session()->put('pendataan_otomatis', ['id_wilayah' => (int) $validated['id_wilayah']]);

        return redirect()->route('pendataan-otomatis.create');
    }

    public function pilihStatusHunian(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status_hunian' => ['required', Rule::in(['Tetap', 'Kos', 'Kontrak'])],
        ]);

        $wizard = (array) session('pendataan_otomatis', []);
        $wizard['status_hunian'] = $validated['status_hunian'];
        unset($wizard['kategori_penghuni'], $wizard['pilihan_kk'], $wizard['id_kk'], $wizard['konfirmasi']);
        $request->session()->put('pendataan_otomatis', $wizard);

        return redirect()->route('pendataan-otomatis.create');
    }

    public function pilihKategori(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_penghuni' => ['required', Rule::in(['Mahasiswa', 'Pekerja'])],
        ]);

        $wizard = (array) session('pendataan_otomatis', []);
        $wizard['kategori_penghuni'] = $validated['kategori_penghuni'];
        $request->session()->put('pendataan_otomatis', $wizard);

        return redirect()->route('pendataan-otomatis.create');
    }

    public function pilihKk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pilihan_kk' => ['required', Rule::in(['existing', 'baru'])],
            'id_kk' => ['nullable', 'integer'],
        ]);

        $wizard = (array) session('pendataan_otomatis', []);
        $wizard['pilihan_kk'] = $validated['pilihan_kk'];
        $wizard['id_kk'] = null;

        if ($validated['pilihan_kk'] === 'existing') {
            $kk = KartuKeluarga::query()
                ->whereKey((int) ($validated['id_kk'] ?? 0))
                ->where('id_wilayah', (int) ($wizard['id_wilayah'] ?? 0))
                ->first();

            if (! $kk instanceof KartuKeluarga) {
                return back()->withErrors(['id_kk' => 'KK yang dipilih tidak tersedia pada alamat ini.']);
            }

            $wizard['id_kk'] = $kk->id_kk;
        }

        $request->session()->put('pendataan_otomatis', $wizard);

        return redirect()->route('pendataan-otomatis.create');
    }

    public function konfirmasiKk(Request $request): RedirectResponse
    {
        $wizard = (array) session('pendataan_otomatis', []);
        $pilihan = $wizard['pilihan_kk'] ?? null;

        if (! in_array($pilihan, ['existing', 'baru'], true)) {
            return back()->withErrors(['pilihan_kk' => 'Pilih Tambah Anggota KK atau Buat KK Baru terlebih dahulu.']);
        }

        if ($pilihan === 'existing') {
            $request->validate(['konfirmasi_keanggotaan' => ['required', 'accepted']]);
        }

        $wizard['konfirmasi'] = true;
        $request->session()->put('pendataan_otomatis', $wizard);

        return redirect()->route('pendataan-otomatis.create');
    }

    public function kirim(
        Request $request,
        NikGuard $nikGuard,
        DokumenIdentitasGuard $dokumenGuard,
        NotifikasiService $notifikasiService,
        OcrService $ocrService,
        DataUsulanService $dataUsulanService,
    ): RedirectResponse {
        $wizard = (array) session('pendataan_otomatis', []);
        if ($request->input('status_hunian') === 'Tetap' && $request->input('role_kk') === 'Anggota') {
            $request->merge([
                'status_perkawinan' => $request->input('status_perkawinan') ?: 'Belum Kawin',
                'kewarganegaraan' => $request->input('kewarganegaraan') ?: 'WNI',
                'golongan_darah' => $request->input('golongan_darah') ?: '-',
            ]);
        }

        $validated = $request->validate([
            'id_wilayah' => ['required', 'integer', Rule::exists('wilayah', 'id_wilayah')->whereNull('deleted_at')],
            'status_hunian' => ['required', Rule::in(['Tetap', 'Kos', 'Kontrak'])],
            'kategori_penghuni' => ['nullable', Rule::requiredIf(fn (): bool => in_array($request->input('status_hunian'), ['Kos', 'Kontrak'], true)), Rule::in(['Mahasiswa', 'Pekerja'])],
            'pilihan_kk' => ['nullable', 'required_if:status_hunian,Tetap', Rule::in(['existing', 'baru'])],
            'id_kk' => ['nullable', 'integer'],
            'nomor_kk' => ['nullable', 'digits:16'],
            'jenis_dokumen' => ['required', Rule::enum(JenisDokumen::class)],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'nomor_dokumen' => ['nullable', 'string', 'max:50'],
            'nik' => ['nullable', 'required_if:jenis_dokumen,KTP', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:1900-01-01'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'status_perkawinan' => ['required', Rule::in(['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'])],
            'role_kk' => ['nullable', 'required_if:status_hunian,Tetap', Rule::in(['KepalaKeluarga', 'Anggota'])],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'kampus' => ['nullable', 'string', 'max:150'],
            'program_studi' => ['nullable', 'string', 'max:150'],
            'pekerjaan' => ['nullable', 'string', 'max:150'],
            'organisasi_perusahaan' => ['nullable', 'string', 'max:150'],
            'keterangan_kamar' => ['nullable', 'string', 'max:100'],
            'golongan_darah' => ['nullable', Rule::in(['A', 'B', 'AB', 'O', '-'])],
            'kewarganegaraan' => ['nullable', Rule::in(['WNI', 'WNA'])],
            'nim' => ['nullable', 'string', 'max:20'],
            'nomor_sim' => ['nullable', 'string', 'max:50'],
            'golongan_sim' => ['nullable', 'string', 'max:10'],
            'jurusan' => ['nullable', 'string', 'max:150'],
            'alamat_lengkap' => ['nullable', 'string', 'max:1000'],
            'alamat_ktp_sumber' => ['nullable', 'string', 'max:1000'],
            'alamat_ktp' => ['nullable', 'string', 'max:2000'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'rt_rw' => ['nullable', 'string', 'max:20'],
            'kelurahan_desa' => ['nullable', 'string', 'max:150'],
            'kecamatan' => ['nullable', 'string', 'max:150'],
            'kabupaten_kota' => ['nullable', 'string', 'max:150'],
            'provinsi' => ['nullable', 'string', 'max:150'],
        ]);

        if ((int) $validated['id_wilayah'] !== (int) ($wizard['id_wilayah'] ?? 0)
            || $validated['status_hunian'] !== ($wizard['status_hunian'] ?? null)
        ) {
            return back()->withErrors(['pilihan_kk' => 'Pilihan alamat atau status hunian tidak konsisten. Pilih ulang pada wizard.']);
        }

        $jenisDokumen = JenisDokumen::from((string) $validated['jenis_dokumen']);

        $anggotaTetap = $validated['status_hunian'] === 'Tetap' && $validated['role_kk'] === 'Anggota';
        $fieldKondisional = match ($jenisDokumen) {
            JenisDokumen::KTP => [
                'nim' => null,
                'jurusan' => null,
                'nomor_sim' => null,
                'golongan_sim' => null,
                'kampus' => null,
                'program_studi' => null,
            ],
            JenisDokumen::SIM => [
                'nik' => null,
                'nim' => null,
                'jurusan' => null,
                'kampus' => null,
                'program_studi' => null,
                'kewarganegaraan' => $anggotaTetap ? ($validated['kewarganegaraan'] ?? 'WNI') : null,
                'alamat_ktp' => null,
            ],
            JenisDokumen::KTM => [
                'nik' => null,
                'golongan_darah' => $anggotaTetap ? ($validated['golongan_darah'] ?? '-') : null,
                'kewarganegaraan' => $anggotaTetap ? ($validated['kewarganegaraan'] ?? 'WNI') : null,
                'nomor_sim' => null,
                'golongan_sim' => null,
                'alamat_ktp' => null,
            ],
        };
        $validated = array_replace($validated, $fieldKondisional);

        if ($validated['status_hunian'] === 'Tetap') {
            if (($validated['pilihan_kk'] ?? null) !== ($wizard['pilihan_kk'] ?? null)) {
                return back()->withErrors(['pilihan_kk' => 'Pilihan KK tidak konsisten. Pilih ulang pada wizard.']);
            }
        } else {
            $validated['pilihan_kk'] = null;
            $validated['id_kk'] = null;
            $validated['nomor_kk'] = null;
            $validated['role_kk'] = null;
        }

        if (($validated['pilihan_kk'] ?? null) === 'existing'
            && (int) ($validated['id_kk'] ?? 0) !== (int) ($wizard['id_kk'] ?? 0)
        ) {
            return back()->withErrors(['id_kk' => 'KK yang dikirim tidak sesuai dengan pilihan wizard.']);
        }

        $jenis = ($validated['pilihan_kk'] ?? null) === 'existing'
            ? JenisPengajuan::TambahAnggota
            : (($validated['status_hunian'] === 'Tetap') ? JenisPengajuan::TambahKK : JenisPengajuan::PendataanAwal);

        $nomorDokumen = $jenisDokumen === JenisDokumen::KTP
            ? ($validated['nik'] ?? null)
            : (($validated['nomor_dokumen'] ?? null)
                ?: ($jenisDokumen === JenisDokumen::SIM ? ($validated['nomor_sim'] ?? null) : ($validated['nim'] ?? null)));

        $alamatKtp = trim((string) ($validated['alamat_ktp'] ?? ''));
        if ($alamatKtp === '') {
            $alamatKtpHasil = AlamatKtpBuilder::susun([
                'alamat_ktp_sumber' => $validated['alamat_ktp_sumber'] ?? null,
                'rt' => $validated['rt'] ?? null,
                'rw' => $validated['rw'] ?? null,
                'rt_rw' => $validated['rt_rw'] ?? null,
                'kelurahan_desa' => $validated['kelurahan_desa'] ?? null,
                'kecamatan' => $validated['kecamatan'] ?? null,
                'kabupaten_kota' => $validated['kabupaten_kota'] ?? null,
                'provinsi' => $validated['provinsi'] ?? null,
            ]);
            $alamatKtp = $alamatKtpHasil ?? '';
        }

        $buatPengajuan = function (?string $nik) use (
            $validated,
            $jenis,
            $jenisDokumen,
            $nomorDokumen,
            $ocrService,
            $request,
            $alamatKtp,
            $dataUsulanService,
        ): array {
            return DB::transaction(function () use ($validated, $jenis, $jenisDokumen, $nomorDokumen, $nik, $ocrService, $request, $alamatKtp, $dataUsulanService): array {
                if (is_string($nik) && $nik !== '') {
                    app(NikGuard::class)->pastikanBelumAda($nik);
                }
                $wilayah = Wilayah::query()
                    ->whereKey((int) $validated['id_wilayah'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $kkTarget = $jenis === JenisPengajuan::TambahAnggota
                    ? KartuKeluarga::query()
                        ->whereKey((int) $validated['id_kk'])
                        ->where('id_wilayah', $wilayah->id_wilayah)
                        ->lockForUpdate()
                        ->firstOrFail()
                    : null;

                $user = User::create([
                    'nama' => $validated['nama_lengkap'],
                    'email' => Str::lower(trim((string) $validated['email'])),
                    'password_hash' => $validated['password'],
                    'role_user' => RoleUser::Warga,
                    'status_aktif' => StatusAkun::MenungguPersetujuan,
                    'id_penduduk' => null,
                ]);

                $pengajuan = PengajuanPendataan::create([
                    'jenis_pengajuan' => $jenis,
                    'status' => StatusPengajuan::Pending,
                    'tanggal_pengajuan' => now(),
                    'id_user' => $user->id_user,
                    'id_kk_target' => $kkTarget?->id_kk,
                    'nik_aktif' => $nik ?: null,
                ]);
                $kode = 'PD-'.$pengajuan->tanggal_pengajuan->format('Y').'-'.str_pad((string) $pengajuan->id_pengajuan, 5, '0', STR_PAD_LEFT);
                $accessToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
                $pengajuan->update([
                    'kode_pengajuan' => $kode,
                    'access_token_hash' => hash('sha256', $accessToken),
                    'access_token_expired_at' => now()->addDays(30),
                ]);

                $dataUsulanService->simpan($pengajuan, [
                    'nik' => $nik ?: null,
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'tempat_lahir' => $validated['tempat_lahir'],
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'status_perkawinan' => $validated['status_perkawinan'],
                    'status_hunian' => $validated['status_hunian'],
                    'kampus' => $validated['kampus'] ?? null,
                    'kategori_penghuni' => $validated['kategori_penghuni'] ?? null,
                    'program_studi' => $validated['program_studi'] ?? null,
                    'pekerjaan' => $validated['pekerjaan'] ?? null,
                    'organisasi_perusahaan' => $validated['organisasi_perusahaan'] ?? null,
                    'keterangan_kamar' => $validated['keterangan_kamar'] ?? null,
                    'kk_tujuan' => $kkTarget?->id_kk,
                    'wilayah_usulan' => $wilayah->id_wilayah,
                    'role_kk' => $validated['role_kk'],
                    'nomor_kk' => $validated['pilihan_kk'] === 'baru' ? ($validated['nomor_kk'] ?? null) : null,
                    'golongan_darah' => $validated['golongan_darah'] ?? null,
                    'kewarganegaraan' => $validated['kewarganegaraan'] ?? null,
                    'nim' => $validated['nim'] ?? null,
                    'nomor_sim' => $validated['nomor_sim'] ?? null,
                    'golongan_sim' => $validated['golongan_sim'] ?? null,
                    'jurusan' => $validated['jurusan'] ?? null,
                    'alamat_lengkap' => $validated['alamat_lengkap'] ?? null,
                    'alamat_kartu' => $alamatKtp !== '' ? $alamatKtp : null,
                ]);

                if (is_string($nomorDokumen) && trim($nomorDokumen) !== '') {
                    $lokasiFinal = null;
                    $keadaanOcr = $ocrService->keadaanSaatIni();
                    $tokenOcr = is_array($keadaanOcr) ? ($keadaanOcr['token'] ?? null) : null;
                    if (is_string($tokenOcr)) {
                        $lokasiSementara = 'tmp/'.$tokenOcr.'.jpg';
                        if (Storage::disk('identitas')->exists($lokasiSementara)) {
                            $lokasiFinal = 'dokumen/'.$pengajuan->id_pengajuan.'/'.Str::lower(Str::random(32)).'.jpg';
                            Storage::disk('identitas')->copy($lokasiSementara, $lokasiFinal);
                        }
                    }

                    if ($lokasiFinal === null) {
                        $foto = $request->file('foto');
                        if ($foto instanceof UploadedFile) {
                            $lokasiFinal = 'dokumen/'.$pengajuan->id_pengajuan.'/'.Str::lower(Str::random(32)).'.'.$foto->getClientOriginalExtension();
                            Storage::disk('identitas')->putFileAs(
                                dirname($lokasiFinal),
                                $foto,
                                basename($lokasiFinal),
                            );
                        }
                    }

                    if (is_string($lokasiFinal)) {
                        DokumenIdentitas::create([
                            'id_pengajuan' => $pengajuan->id_pengajuan,
                            'jenis_dokumen' => $jenisDokumen,
                            'nomor_dokumen' => trim($nomorDokumen),
                            'lokasi_berkas' => $lokasiFinal,
                            'waktu_unggah' => now(),
                        ]);
                    }

                    if (is_string($tokenOcr)) {
                        $ocrService->lupakan();
                    }
                }

                return ['pengajuan' => $pengajuan, 'access_token' => $accessToken];
            });
        };

        $nik = isset($validated['nik']) && is_string($validated['nik']) && $validated['nik'] !== ''
            ? $validated['nik']
            : null;
        $buatDenganIdentitas = function (?string $nikTernormalisasi) use (
            $jenisDokumen,
            $nomorDokumen,
            $dokumenGuard,
            $buatPengajuan,
        ): array {
            if ($jenisDokumen === JenisDokumen::KTP || ! is_string($nomorDokumen) || trim($nomorDokumen) === '') {
                return $buatPengajuan($nikTernormalisasi);
            }

            return $dokumenGuard->dengan($jenisDokumen, $nomorDokumen, function () use (
                $dokumenGuard,
                $jenisDokumen,
                $nomorDokumen,
                $buatPengajuan,
                $nikTernormalisasi,
            ): array {
                $dokumenGuard->pastikanBelumAda($jenisDokumen, $nomorDokumen);

                return $buatPengajuan($nikTernormalisasi);
            });
        };

        $hasil = $nik
            ? $nikGuard->dengan($nik, fn (string $nikTernormalisasi): array => $buatDenganIdentitas($nikTernormalisasi))
            : $buatDenganIdentitas(null);

        $request->session()->forget('pendataan_otomatis');
        $request->session()->flash('token_pelacakan', $hasil['access_token']);
        $pengajuan = $hasil['pengajuan'];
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
            ->route('pendataan-otomatis.create')
            ->with('pengajuan_berhasil', $hasil['pengajuan']);
    }
}

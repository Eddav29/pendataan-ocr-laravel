<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publik;

use App\Enums\JenisPengajuan;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\DataUsulan;
use App\Models\KartuKeluarga;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\Nik\NikGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PendataanOtomatisController extends Controller
{
    public function create(): View
    {
        $alamatDipilih = session('pendataan_otomatis.id_wilayah')
            ? Wilayah::query()->find(session('pendataan_otomatis.id_wilayah'))
            : null;

        return view('publik.pendataan-otomatis', [
            'daftarAlamat' => Wilayah::query()->orderBy('nama_jalan')->orderBy('nomor_rumah')->get(),
            'alamatDipilih' => $alamatDipilih,
            'daftarKK' => $alamatDipilih
                ? KartuKeluarga::query()->where('id_wilayah', $alamatDipilih->id_wilayah)->with('anggota')->orderBy('nomor_kk')->get()
                : collect(),
            'pilihan' => session('pendataan_otomatis.pilihan_kk'),
            'kkDipilih' => session('pendataan_otomatis.id_kk')
                ? KartuKeluarga::query()->find(session('pendataan_otomatis.id_kk'))
                : null,
        ]);
    }

    public function pilihAlamat(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_wilayah' => ['required', 'integer', Rule::exists('wilayah', 'id_wilayah')],
        ]);

        $request->session()->put('pendataan_otomatis', ['id_wilayah' => (int) $validated['id_wilayah']]);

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

    public function kirim(Request $request, NikGuard $nikGuard): RedirectResponse
    {
        $wizard = (array) session('pendataan_otomatis', []);
        $validated = $request->validate([
            'id_wilayah' => ['required', 'integer', Rule::exists('wilayah', 'id_wilayah')],
            'pilihan_kk' => ['required', Rule::in(['existing', 'baru'])],
            'id_kk' => ['nullable', 'integer'],
            'nomor_kk' => ['nullable', 'required_if:pilihan_kk,baru', 'digits:16'],
            'nik' => ['required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:1900-01-01'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'status_perkawinan' => ['required', Rule::in(['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'])],
            'status_hunian' => ['required', Rule::in(['Warga', 'Kontrak', 'Kos', 'WargaTidakBerdomisili'])],
            'role_kk' => ['required', Rule::in(['KepalaKeluarga', 'Anggota'])],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'kampus' => ['nullable', 'string', 'max:150'],
            'golongan_darah' => ['nullable', Rule::in(['A', 'B', 'AB', 'O', '-'])],
            'kewarganegaraan' => ['nullable', Rule::in(['WNI', 'WNA'])],
            'nim' => ['nullable', 'string', 'max:20'],
            'nomor_sim' => ['nullable', 'string', 'max:50'],
            'jurusan' => ['nullable', 'string', 'max:150'],
            'alamat_lengkap' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((int) $validated['id_wilayah'] !== (int) ($wizard['id_wilayah'] ?? 0)
            || $validated['pilihan_kk'] !== ($wizard['pilihan_kk'] ?? null)
        ) {
            return back()->withErrors(['pilihan_kk' => 'Pilihan alamat atau KK tidak konsisten. Pilih ulang pada wizard.']);
        }

        if ($validated['pilihan_kk'] === 'existing'
            && (int) ($validated['id_kk'] ?? 0) !== (int) ($wizard['id_kk'] ?? 0)
        ) {
            return back()->withErrors(['id_kk' => 'KK yang dikirim tidak sesuai dengan pilihan wizard.']);
        }

        $jenis = $validated['pilihan_kk'] === 'existing'
            ? JenisPengajuan::TambahAnggota
            : JenisPengajuan::TambahKK;

        $hasil = $nikGuard->dengan((string) $validated['nik'], function (string $nik) use ($validated, $jenis): array {
            return DB::transaction(function () use ($validated, $jenis, $nik): array {
                app(NikGuard::class)->pastikanBelumAda($nik);
                $wilayah = Wilayah::query()->findOrFail((int) $validated['id_wilayah']);
                $kkTarget = $jenis === JenisPengajuan::TambahAnggota
                    ? KartuKeluarga::query()->whereKey((int) $validated['id_kk'])->where('id_wilayah', $wilayah->id_wilayah)->firstOrFail()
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
                    'nik_aktif' => $nik,
                ]);
                $kode = 'PD-'.$pengajuan->tanggal_pengajuan->format('Y').'-'.str_pad((string) $pengajuan->id_pengajuan, 5, '0', STR_PAD_LEFT);
                $accessToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
                $pengajuan->update([
                    'kode_pengajuan' => $kode,
                    'access_token_hash' => hash('sha256', $accessToken),
                    'access_token_expired_at' => now()->addDays(30),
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
                    'kampus_usulan' => $validated['kampus'] ?? null,
                    'kk_tujuan' => $kkTarget?->id_kk,
                    'wilayah_usulan' => $wilayah->id_wilayah,
                    'role_kk_usulan' => $validated['role_kk'],
                    'nomor_kk_usulan' => $validated['pilihan_kk'] === 'baru' ? $validated['nomor_kk'] : null,
                    'golongan_darah' => $validated['golongan_darah'] ?? null,
                    'kewarganegaraan' => $validated['kewarganegaraan'] ?? null,
                    'nim' => $validated['nim'] ?? null,
                    'nomor_sim' => $validated['nomor_sim'] ?? null,
                    'jurusan' => $validated['jurusan'] ?? null,
                    'alamat_lengkap' => $validated['alamat_lengkap'] ?? null,
                ]);

                return ['pengajuan' => $pengajuan, 'access_token' => $accessToken];
            });
        });

        $request->session()->forget('pendataan_otomatis');
        $request->session()->flash('token_pelacakan', $hasil['access_token']);

        return redirect()
            ->route('pendataan-otomatis.create')
            ->with('pengajuan_berhasil', $hasil['pengajuan']);
    }
}

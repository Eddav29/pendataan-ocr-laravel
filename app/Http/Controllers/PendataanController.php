<?php

namespace App\Http\Controllers;

use App\Enums\JenisPengajuan;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\RevisiPengajuan;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_wilayah' => ['required', 'integer', 'exists:wilayah,id_wilayah'],
            'pilihan_kk' => ['required', 'in:baru,existing'],
            'id_kk' => ['nullable', 'integer', 'required_if:pilihan_kk,existing', 'exists:kartu_keluarga,id_kk'],
            'nomor_kk' => ['nullable', 'required_if:pilihan_kk,baru', 'digits:16'],
            'nik' => ['required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'status_perkawinan' => ['required', 'in:Belum Kawin,Kawin,Cerai Hidup,Cerai Mati'],
            'status_hunian' => ['required', 'in:Warga,Kontrak,Kos,WargaTidakBerdomisili'],
            'role_kk' => ['required', 'in:KepalaKeluarga,Anggota'],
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
        ]);

        $wilayah = Wilayah::query()->findOrFail($validated['id_wilayah']);

        if ($validated['pilihan_kk'] === 'existing') {
            $kk = KartuKeluarga::query()
                ->whereKey($validated['id_kk'])
                ->where('id_wilayah', $wilayah->id_wilayah)
                ->firstOrFail();

            $jenis = JenisPengajuan::TambahAnggota;
            $kkTarget = $kk->id_kk;
        } else {
            $jenis = JenisPengajuan::TambahKK;
            $kkTarget = null;
        }

        $pengajuan = DB::transaction(function () use ($validated, $wilayah, $jenis, $kkTarget) {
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
                'wilayah_usulan' => $wilayah->id_wilayah,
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
            ]);

            return $pengajuan;
        });

        return redirect()
            ->route('pendataan.status', $pengajuan)
            ->with('success', 'Pengajuan pendataan berhasil dikirim dan menunggu validasi Ketua RT.');
    }

    public function status(PengajuanPendataan $pengajuan): View
    {
        abort_unless(auth()->id() === $pengajuan->id_user, 403);

        $pengajuan->load(['dataUsulan', 'kkTarget', 'pembuat']);

        return view('pendataan.status', ['pengajuan' => $pengajuan]);
    }

    public function approve(PengajuanPendataan $pengajuan): RedirectResponse
    {
        abort_unless(auth()->user()?->role_user->value === 'KetuaRT', 403);

        abort_unless(in_array($pengajuan->status->value, [
            StatusPengajuan::Pending->value,
            StatusPengajuan::Revisi->value,
        ], true), 422);

        DB::transaction(function () use ($pengajuan) {
            $usulan = $pengajuan->dataUsulan()->firstOrFail();

            $idKK = $pengajuan->kkTarget?->id_kk;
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
                'id_wilayah' => $usulan->wilayah_usulan,
                'golongan_darah' => $usulan->golongan_darah,
                'kewarganegaraan' => $usulan->kewarganegaraan,
                'berlaku_sampai' => $usulan->berlaku_sampai,
                'nim' => $usulan->nim,
                'nomor_sim' => $usulan->nomor_sim,
                'jurusan' => $usulan->jurusan,
                'alamat_lengkap' => $usulan->alamat_lengkap,
                'alamat_kartu' => $usulan->alamat_kartu,
            ]);

            $pengajuan->pembuat->update(['id_penduduk' => $penduduk->id_penduduk]);
            $pengajuan->pembuat->update([
                'status_aktif' => StatusAkun::Aktif,
            ]);
            $pengajuan->update([
                'status' => StatusPengajuan::Disetujui,
                'tanggal_validasi' => now(),
                'id_validator' => auth()->id(),
                'access_token_revoked_at' => now(),
            ]);
        });

        return back()->with('success', 'Pengajuan telah disetujui dan menjadi data penduduk resmi.');
    }

    public function requestRevision(PengajuanPendataan $pengajuan, Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->role_user->value === 'KetuaRT', 403);
        abort_unless($pengajuan->status === StatusPengajuan::Pending, 422);

        $validated = $request->validate([
            'catatan_revisi' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($pengajuan, $validated): void {
            $sebelum = $pengajuan->dataUsulan?->only([
                'nik', 'nama_lengkap_usulan', 'tempat_lahir_usulan',
                'tanggal_lahir_usulan', 'jenis_kelamin_usulan',
                'status_perkawinan_usulan', 'status_hunian', 'alamat_lengkap',
            ]) ?? [];

            $pengajuan->update([
                'status' => StatusPengajuan::Revisi,
                'catatan_revisi' => $validated['catatan_revisi'],
                'id_validator' => auth()->id(),
            ]);

            RevisiPengajuan::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_validator' => auth()->id(),
                'catatan' => $validated['catatan_revisi'],
                'data_sebelum' => $sebelum,
                'data_sesudah' => null,
                'diajukan_pada' => now(),
                'diselesaikan_pada' => null,
            ]);
        });

        return back()->with('success', 'Pengajuan dikembalikan untuk revisi.');
    }

    public function reject(PengajuanPendataan $pengajuan, Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->role_user->value === 'KetuaRT', 403);
        abort_unless(in_array($pengajuan->status->value, [
            StatusPengajuan::Pending->value,
            StatusPengajuan::Revisi->value,
        ], true), 422);

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($pengajuan, $validated): void {
            $pengajuan->update([
                'status' => StatusPengajuan::Ditolak,
                'alasan_penolakan' => $validated['alasan_penolakan'],
                'tanggal_validasi' => now(),
                'id_validator' => auth()->id(),
                'access_token_revoked_at' => now(),
                'nik_aktif' => null,
            ]);

            $pengajuan->pembuat->update([
                'status_aktif' => StatusAkun::Nonaktif,
            ]);
        });

        return back()->with('success', 'Pengajuan ditolak.');
    }
}

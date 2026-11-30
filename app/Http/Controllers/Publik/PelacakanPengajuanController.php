<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publik;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\PengajuanPendataan;
use App\Models\RevisiPengajuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PelacakanPengajuanController extends Controller
{
    public function index(): View
    {
        return view('publik.lacak', [
            'pengajuan' => null,
            'detailDibuka' => false,
        ]);
    }

    public function cari(Request $request): View|RedirectResponse
    {
        $request->validate([
            'kode_pengajuan' => ['required', 'string', 'max:30'],
        ]);

        $pengajuan = PengajuanPendataan::query()
            ->where('kode_pengajuan', strtoupper(trim((string) $request->string('kode_pengajuan'))))
            ->first();

        if (! $pengajuan instanceof PengajuanPendataan) {
            return back()->withErrors(['kode_pengajuan' => 'Kode pengajuan tidak ditemukan.']);
        }

        $request->session()->put('pelacakan.kode', $pengajuan->kode_pengajuan);

        return view('publik.lacak', [
            'pengajuan' => $pengajuan,
            'detailDibuka' => false,
        ]);
    }

    public function token(Request $request): View|RedirectResponse
    {
        $request->validate([
            'kode_pengajuan' => ['required', 'string', 'max:30'],
            'access_token' => ['required', 'string', 'min:32', 'max:128'],
        ]);

        $pengajuan = PengajuanPendataan::query()
            ->where('kode_pengajuan', strtoupper(trim((string) $request->string('kode_pengajuan'))))
            ->first();

        if (
            ! $pengajuan instanceof PengajuanPendataan
            || ! is_string($pengajuan->access_token_hash)
            || ($pengajuan->access_token_expired_at !== null && now()->greaterThan($pengajuan->access_token_expired_at))
            || $pengajuan->access_token_revoked_at !== null
        ) {
            return back()->withErrors(['access_token' => 'Token tidak valid, kedaluwarsa, atau dicabut.']);
        }

        $tokenHash = hash('sha256', (string) $request->string('access_token'));

        if (! hash_equals($pengajuan->access_token_hash, $tokenHash)) {
            return back()->withErrors(['access_token' => 'Token tidak sesuai dengan kode pengajuan.']);
        }

        $pengajuan->load(['dataUsulan', 'kkTarget', 'revisi.validator']);

        return view('publik.lacak', [
            'pengajuan' => $pengajuan,
            'detailDibuka' => true,
        ]);
    }

    public function revisi(Request $request): RedirectResponse
    {
        $request->validate([
            'kode_pengajuan' => ['required', 'string', 'max:30'],
            'access_token' => ['required', 'string', 'min:32', 'max:128'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:1900-01-01'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'status_perkawinan' => ['required', 'in:Belum Kawin,Kawin,Cerai Hidup,Cerai Mati'],
            'status_hunian' => ['required', 'in:Warga,Kontrak,Kos,WargaTidakBerdomisili'],
            'alamat_lengkap' => ['nullable', 'string', 'max:1000'],
        ]);

        $pengajuan = PengajuanPendataan::query()
            ->where('kode_pengajuan', strtoupper(trim((string) $request->string('kode_pengajuan'))))
            ->with('dataUsulan')
            ->first();

        if (
            ! $pengajuan instanceof PengajuanPendataan
            || $pengajuan->status !== StatusPengajuan::Revisi
            || ! is_string($pengajuan->access_token_hash)
            || ($pengajuan->access_token_expired_at !== null && now()->greaterThan($pengajuan->access_token_expired_at))
            || $pengajuan->access_token_revoked_at !== null
        ) {
            return back()->withErrors(['access_token' => 'Pengajuan tidak dapat direvisi atau token tidak berlaku.']);
        }

        $tokenHash = hash('sha256', (string) $request->string('access_token'));

        if (! hash_equals($pengajuan->access_token_hash, $tokenHash)) {
            return back()->withErrors(['access_token' => 'Token tidak sesuai dengan kode pengajuan.']);
        }

        $usulan = $pengajuan->dataUsulan;

        if (! $usulan) {
            return back()->withErrors(['akses' => 'Data usulan tidak ditemukan.']);
        }

        $catatanRevisi = $pengajuan->catatan_revisi;

        $sebelum = $usulan->only([
            'nama_lengkap_usulan',
            'tempat_lahir_usulan',
            'tanggal_lahir_usulan',
            'jenis_kelamin_usulan',
            'status_perkawinan_usulan',
            'status_hunian',
            'alamat_lengkap',
        ]);

        $dataSesudah = [
            'nama_lengkap_usulan' => (string) $request->string('nama_lengkap'),
            'tempat_lahir_usulan' => (string) $request->string('tempat_lahir'),
            'tanggal_lahir_usulan' => (string) $request->string('tanggal_lahir'),
            'jenis_kelamin_usulan' => (string) $request->string('jenis_kelamin'),
            'status_perkawinan_usulan' => (string) $request->string('status_perkawinan'),
            'status_hunian' => (string) $request->string('status_hunian'),
            'alamat_lengkap' => $request->string('alamat_lengkap')->toString() ?: null,
        ];

        $usulan->update($dataSesudah);
        $pengajuan->update([
            'status' => StatusPengajuan::Pending,
            'catatan_revisi' => null,
        ]);

        RevisiPengajuan::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_validator' => $pengajuan->id_validator,
            'catatan' => $catatanRevisi ?: 'Pengajuan diperbarui oleh pemohon.',
            'data_sebelum' => $sebelum,
            'data_sesudah' => $dataSesudah,
            'diajukan_pada' => now(),
            'diselesaikan_pada' => now(),
        ]);

        return redirect()
            ->route('lacak.index')
            ->with('status', 'Perbaikan berhasil dikirim. Pengajuan kembali berstatus Pending.');
    }
}

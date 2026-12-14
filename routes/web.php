<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AturUlangKataSandiController;
use App\Http\Controllers\Auth\GantiKataSandiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LupaKataSandiController;
use App\Http\Controllers\Auth\ProfilController;
use App\Http\Controllers\KartuKeluargaController;
use App\Http\Controllers\KetuaRt\AkunController;
use App\Http\Controllers\KetuaRt\AuditAktivitasController;
use App\Http\Controllers\KetuaRt\DashboardController as KetuaRtDashboardController;
use App\Http\Controllers\KetuaRt\LaporanController as KetuaRtLaporanController;
use App\Http\Controllers\KetuaRt\LayananAdministrasiController as KetuaRtLayananController;
use App\Http\Controllers\KetuaRt\SekretarisController;
use App\Http\Controllers\KetuaRt\WilayahController as KetuaRtWilayahController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PendataanController;
use App\Http\Controllers\Publik\BerandaController;
use App\Http\Controllers\Publik\OcrController;
use App\Http\Controllers\Publik\PelacakanPengajuanController;
use App\Http\Controllers\Publik\PendataanOtomatisController;
use App\Http\Controllers\Warga\DashboardController as WargaDashboardController;
use App\Http\Controllers\Warga\LayananAdministrasiController as WargaLayananController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');

if (app()->environment(['local', 'testing'])) {
    $kodeErrorDev = [400, 401, 403, 404, 405, 413, 419, 429, 500, 503];

    Route::prefix('dev/errors')->name('dev.errors.')->group(function () use ($kodeErrorDev): void {
        Route::get('/', static fn () => view('dev.errors', ['codes' => $kodeErrorDev]))->name('index');
        Route::get('/{kode}', static fn (int $kode): never => abort($kode))
            ->whereIn('kode', array_map('strval', $kodeErrorDev))
            ->name('show');
    });
}

Route::post('/ocr/ekstrak', [OcrController::class, 'ekstrak'])
    ->middleware('throttle:ocr')
    ->name('ocr.ekstrak');

Route::controller(PendataanOtomatisController::class)->prefix('pendataan-otomatis')->group(function (): void {
    Route::get('/', 'create')->name('pendataan-otomatis.create');
    Route::post('/kembali-alamat', 'kembaliKeAlamat')->name('pendataan-otomatis.kembali-alamat');
    Route::post('/kembali-status-hunian', 'kembaliKeStatusHunian')->name('pendataan-otomatis.kembali-status-hunian');
    Route::post('/kembali-kk', 'kembaliKeKk')->name('pendataan-otomatis.kembali-kk');
    Route::post('/kembali-konfirmasi', 'kembaliKeKonfirmasi')->name('pendataan-otomatis.kembali-konfirmasi');
    Route::post('/pilih-alamat', 'pilihAlamat')->name('pendataan-otomatis.pilih-alamat');
    Route::post('/pilih-status-hunian', 'pilihStatusHunian')->name('pendataan-otomatis.pilih-status-hunian');
    Route::post('/pilih-kategori', 'pilihKategori')->name('pendataan-otomatis.pilih-kategori');
    Route::post('/pilih-kk', 'pilihKk')->name('pendataan-otomatis.pilih-kk');
    Route::post('/konfirmasi-kk', 'konfirmasiKk')->name('pendataan-otomatis.konfirmasi-kk');
    Route::post('/kirim', 'kirim')
        ->middleware('throttle:pendataan-publik')
        ->name('pendataan-otomatis.kirim');
});

Route::controller(PelacakanPengajuanController::class)->prefix('lacak')->group(function (): void {
    Route::get('/', 'index')->name('lacak.index');
    Route::post('/cari', 'cari')->middleware('throttle:login')->name('lacak.cari');
    Route::post('/token', 'token')->middleware('throttle:login')->name('lacak.token');
    Route::post('/revisi', 'revisi')->middleware('throttle:login')->name('lacak.revisi');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.proses');
    Route::get('/lupa-kata-sandi', [LupaKataSandiController::class, 'create'])
        ->name('password.request');
    Route::post('/lupa-kata-sandi', [LupaKataSandiController::class, 'store'])
        ->middleware('throttle:lupa-kata-sandi')
        ->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [AturUlangKataSandiController::class, 'create'])
        ->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [AturUlangKataSandiController::class, 'store'])
        ->name('password.update');
});

Route::post('/keluar', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'akun.aktif', 'sandi.awal'])->group(function (): void {
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');
});

// [PROPOSED] Rute akun untuk mengganti kata sandi, termasuk kata sandi awal.
Route::middleware(['auth', 'akun.aktif'])->group(function (): void {
    Route::get('/akun/profil', [ProfilController::class, 'edit'])
        ->name('akun.profil');
    Route::put('/akun/profil', [ProfilController::class, 'update'])
        ->middleware('throttle:reauth')
        ->name('akun.profil.perbarui');
    Route::get('/akun/kata-sandi', [GantiKataSandiController::class, 'edit'])
        ->name('akun.kata-sandi');
    Route::put('/akun/kata-sandi', [GantiKataSandiController::class, 'update'])
        ->middleware('throttle:reauth')
        ->name('akun.kata-sandi.perbarui');
});

// [PROPOSED] Dashboard sementara untuk menguji pengalihan dan batas peran.
Route::get('/warga/dashboard', [WargaDashboardController::class, 'index'])
    ->middleware(['auth', 'akun.aktif', 'peran:Warga', 'sandi.awal'])
    ->name('warga.dashboard');
Route::middleware(['auth', 'akun.aktif', 'peran:Warga', 'sandi.awal'])->group(function (): void {
    Route::get('/warga/kk/{kartuKeluarga:id_kk}', [KartuKeluargaController::class, 'show'])
        ->name('warga.kk.show');
    Route::get('/warga/kk/{kartuKeluarga:id_kk}/anggota/tambah', [KartuKeluargaController::class, 'createAnggota'])
        ->name('warga.kk.anggota.create');
    Route::post('/warga/kk/{kartuKeluarga:id_kk}/anggota', [KartuKeluargaController::class, 'storeAnggota'])
        ->name('warga.kk.anggota.store');
    Route::get('/warga/layanan', [WargaLayananController::class, 'index'])
        ->name('warga.layanan.index');
    Route::get('/warga/layanan/{layanan:id_layanan}/ajukan', [WargaLayananController::class, 'create'])
        ->name('warga.layanan.create');
    Route::post('/warga/layanan/{layanan:id_layanan}', [WargaLayananController::class, 'store'])
        ->name('warga.layanan.store');
    Route::get('/warga/layanan/pengajuan/{pengajuan:id_pengajuan_layanan}', [WargaLayananController::class, 'show'])
        ->name('warga.layanan.show');
    Route::post('/warga/layanan/pengajuan/{pengajuan:id_pengajuan_layanan}/revisi', [WargaLayananController::class, 'revisi'])
        ->name('warga.layanan.revisi');
    Route::get('/warga/layanan/pengajuan/{idPengajuan}/dokumen/{idDokumen}', [WargaLayananController::class, 'unduh'])
        ->name('warga.layanan.dokumen');
});
Route::get('/ketua-rt/dashboard', [KetuaRtDashboardController::class, 'index'])
    ->middleware(['auth', 'akun.aktif', 'peran:KetuaRT,Sekretaris', 'sandi.awal'])
    ->name('ketua-rt.dashboard');
Route::middleware(['auth', 'akun.aktif', 'peran:KetuaRT,Sekretaris', 'sandi.awal'])->group(function (): void {
    Route::get('/ketua-rt/sekretaris', [SekretarisController::class, 'index'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.sekretaris.index');
    Route::get('/ketua-rt/sekretaris/cari-penduduk', [SekretarisController::class, 'cariPenduduk'])
        ->middleware(['peran:KetuaRT', 'throttle:30,1'])
        ->name('ketua-rt.sekretaris.cari-penduduk');
    Route::post('/ketua-rt/sekretaris', [SekretarisController::class, 'store'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.sekretaris.store');
    Route::delete('/ketua-rt/sekretaris/{idUser}', [SekretarisController::class, 'destroy'])
        ->whereNumber('idUser')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.sekretaris.destroy');
    Route::get('/ketua-rt/akun', [AkunController::class, 'index'])
        ->name('ketua-rt.akun.index');
    Route::get('/ketua-rt/akun/cari-penduduk', [AkunController::class, 'cariPenduduk'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.akun.cari-penduduk');
    Route::get('/ketua-rt/akun/create', [AkunController::class, 'create'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.akun.create');
    Route::post('/ketua-rt/akun', [AkunController::class, 'store'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.akun.store');
    Route::get('/ketua-rt/akun/{idUser}/edit', [AkunController::class, 'edit'])
        ->whereNumber('idUser')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.akun.edit');
    Route::put('/ketua-rt/akun/{idUser}', [AkunController::class, 'update'])
        ->whereNumber('idUser')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.akun.update');
    Route::delete('/ketua-rt/akun/{idUser}', [AkunController::class, 'destroy'])
        ->whereNumber('idUser')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.akun.destroy');
    Route::get('/ketua-rt/akun/{idUser}', [AkunController::class, 'show'])
        ->whereNumber('idUser')
        ->name('ketua-rt.akun.show');
    Route::get('/ketua-rt/wilayah', [KetuaRtWilayahController::class, 'index'])
        ->name('ketua-rt.wilayah.index');
    Route::post('/ketua-rt/wilayah', [KetuaRtWilayahController::class, 'store'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.wilayah.store');
    Route::get('/ketua-rt/wilayah/{wilayah:id_wilayah}/edit', [KetuaRtWilayahController::class, 'edit'])
        ->whereNumber('wilayah')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.wilayah.edit');
    Route::put('/ketua-rt/wilayah/{wilayah:id_wilayah}', [KetuaRtWilayahController::class, 'update'])
        ->whereNumber('wilayah')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.wilayah.update');
    Route::delete('/ketua-rt/wilayah/{wilayah:id_wilayah}', [KetuaRtWilayahController::class, 'destroy'])
        ->whereNumber('wilayah')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.wilayah.destroy');
    Route::get('/ketua-rt/audit', [AuditAktivitasController::class, 'index'])
        ->name('ketua-rt.audit.index');
    Route::post('/ketua-rt/audit/export.csv', [AuditAktivitasController::class, 'export'])
        ->middleware('throttle:reauth')
        ->name('ketua-rt.audit.export');
    Route::get('/ketua-rt/penduduk/data', [KetuaRtDashboardController::class, 'pendudukData'])
        ->name('ketua-rt.penduduk.data');
    Route::get('/ketua-rt/kk/data', [KetuaRtDashboardController::class, 'kartuKeluargaData'])
        ->name('ketua-rt.kk.data');
    Route::get('/ketua-rt/pengajuan/data', [KetuaRtDashboardController::class, 'pengajuanPendataanData'])
        ->name('ketua-rt.pengajuan.data');
    Route::get('/ketua-rt/pengajuan/{idPengajuan}/dokumen/{idDokumen}', [PendataanController::class, 'unduhDokumen'])
        ->whereNumber('idPengajuan')
        ->whereNumber('idDokumen')
        ->name('ketua-rt.pengajuan.dokumen');
    Route::get('/ketua-rt/layanan/data', [KetuaRtDashboardController::class, 'layananAdministrasiData'])
        ->name('ketua-rt.layanan.data');
    Route::get('/ketua-rt/penduduk/tambah', [KetuaRtDashboardController::class, 'createPenduduk'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.penduduk.create');
    Route::post('/ketua-rt/penduduk', [KetuaRtDashboardController::class, 'storePenduduk'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.penduduk.store');
    Route::get('/ketua-rt/penduduk/{penduduk:id_penduduk}', [KetuaRtDashboardController::class, 'showPenduduk'])
        ->whereNumber('penduduk')
        ->name('ketua-rt.penduduk.show');
    Route::get('/ketua-rt/penduduk/{penduduk:id_penduduk}/edit', [KetuaRtDashboardController::class, 'editPenduduk'])
        ->whereNumber('penduduk')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.penduduk.edit');
    Route::put('/ketua-rt/penduduk/{penduduk:id_penduduk}', [KetuaRtDashboardController::class, 'updatePenduduk'])
        ->whereNumber('penduduk')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.penduduk.update');
    Route::get('/ketua-rt/penduduk/arsip', [KetuaRtDashboardController::class, 'archivedPenduduk'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.penduduk.arsip');
    Route::delete('/ketua-rt/penduduk/{penduduk:id_penduduk}/arsip', [KetuaRtDashboardController::class, 'archivePenduduk'])
        ->whereNumber('penduduk')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.penduduk.archive');
    Route::get('/ketua-rt/penduduk/export.csv', [KetuaRtDashboardController::class, 'exportPenduduk'])
        ->name('ketua-rt.penduduk.export');
    Route::get('/ketua-rt/kk/tambah', [KartuKeluargaController::class, 'create'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.create');
    Route::post('/ketua-rt/kk', [KartuKeluargaController::class, 'store'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.store');
    Route::get('/ketua-rt/kk/arsip', [KartuKeluargaController::class, 'arsip'])
        ->name('ketua-rt.kk.arsip');
    Route::get('/ketua-rt/kk/arsip/{idKk}', [KartuKeluargaController::class, 'showArsip'])
        ->whereNumber('idKk')
        ->name('ketua-rt.kk.arsip.show');
    Route::put('/ketua-rt/kk/{idKk}/nomor', [KartuKeluargaController::class, 'updateNomor'])
        ->whereNumber('idKk')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.nomor.update');
    Route::delete('/ketua-rt/kk/{idKk}/arsip', [KartuKeluargaController::class, 'archive'])
        ->whereNumber('idKk')
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.archive');
    Route::get('/ketua-rt/kk/{kartuKeluarga:id_kk}', [KartuKeluargaController::class, 'showAdmin'])
        ->name('ketua-rt.kk.show');
    Route::get('/ketua-rt/kk/{kartuKeluarga:id_kk}/anggota/tambah', [KartuKeluargaController::class, 'createAnggota'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.anggota.create');
    Route::post('/ketua-rt/kk/{kartuKeluarga:id_kk}/anggota', [KartuKeluargaController::class, 'storeAnggota'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.anggota.store');
    Route::post('/ketua-rt/kk/{idKk}/anggota/{idPenduduk}/keluarkan', [KartuKeluargaController::class, 'keluarkanAnggota'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.anggota.keluarkan');
    Route::post('/ketua-rt/kk/{idKk}/anggota/{idPenduduk}/pindahkan', [KartuKeluargaController::class, 'pindahkanAnggota'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.anggota.pindahkan');
    Route::post('/ketua-rt/kk/{idKk}/anggota/{idPenduduk}/kepala', [KartuKeluargaController::class, 'tetapkanKepala'])
        ->middleware('peran:KetuaRT')
        ->name('ketua-rt.kk.anggota.kepala');
    Route::get('/ketua-rt/layanan', [KetuaRtLayananController::class, 'index'])
        ->name('ketua-rt.layanan.index');
    Route::get('/ketua-rt/layanan/pengajuan/{pengajuan:id_pengajuan_layanan}', [KetuaRtLayananController::class, 'show'])
        ->name('ketua-rt.layanan.show');
    Route::post('/ketua-rt/layanan/pengajuan/{pengajuan:id_pengajuan_layanan}/proses', [KetuaRtLayananController::class, 'proses'])
        ->name('ketua-rt.layanan.proses');
    Route::post('/ketua-rt/layanan/pengajuan/{pengajuan:id_pengajuan_layanan}/revisi', [KetuaRtLayananController::class, 'revisi'])
        ->name('ketua-rt.layanan.revisi');
    Route::post('/ketua-rt/layanan/pengajuan/{pengajuan:id_pengajuan_layanan}/tolak', [KetuaRtLayananController::class, 'tolak'])
        ->name('ketua-rt.layanan.tolak');
    Route::post('/ketua-rt/layanan/pengajuan/{pengajuan:id_pengajuan_layanan}/selesai', [KetuaRtLayananController::class, 'selesai'])
        ->name('ketua-rt.layanan.selesai');
    Route::get('/ketua-rt/layanan/pengajuan/{idPengajuan}/dokumen/{idDokumen}', [KetuaRtLayananController::class, 'unduh'])
        ->name('ketua-rt.layanan.dokumen');
    Route::get('/ketua-rt/laporan', [KetuaRtLaporanController::class, 'index'])
        ->name('ketua-rt.laporan.index');
    Route::get('/ketua-rt/laporan/export.csv', [KetuaRtLaporanController::class, 'exportCsv'])
        ->name('ketua-rt.laporan.export');
});

Route::middleware(['auth', 'sandi.awal'])->group(function (): void {
    Route::get('/pendataan', [PendataanController::class, 'create'])->name('pendataan.create');
    Route::post('/pendataan', [PendataanController::class, 'store'])->name('pendataan.store');
    Route::get('/pendataan/{pengajuan:id_pengajuan}/status', [PendataanController::class, 'status'])->name('pendataan.status');
    Route::post('/pendataan/{pengajuan:id_pengajuan}/setujui', [PendataanController::class, 'approve'])->name('pendataan.approve');
    Route::post('/pendataan/{pengajuan:id_pengajuan}/revisi', [PendataanController::class, 'requestRevision'])->name('pendataan.revisi');
    Route::post('/pendataan/{pengajuan:id_pengajuan}/tolak', [PendataanController::class, 'reject'])->name('pendataan.tolak');
});

<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AturUlangKataSandiController;
use App\Http\Controllers\Auth\GantiKataSandiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LupaKataSandiController;
use App\Http\Controllers\KetuaRt\DashboardController as KetuaRtDashboardController;
use App\Http\Controllers\PendataanController;
use App\Http\Controllers\Publik\BerandaController;
use App\Http\Controllers\Publik\OcrController;
use App\Http\Controllers\Publik\PelacakanPengajuanController;
use App\Http\Controllers\Publik\PendataanOtomatisController;
use App\Http\Controllers\Warga\DashboardController as WargaDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');

Route::post('/ocr/ekstrak', [OcrController::class, 'ekstrak'])
    ->middleware('throttle:ocr')
    ->name('ocr.ekstrak');

Route::controller(PendataanOtomatisController::class)->prefix('pendataan-otomatis')->group(function (): void {
    Route::get('/', 'create')->name('pendataan-otomatis.create');
    Route::post('/pilih-alamat', 'pilihAlamat')->name('pendataan-otomatis.pilih-alamat');
    Route::post('/pilih-kk', 'pilihKk')->name('pendataan-otomatis.pilih-kk');
    Route::post('/konfirmasi-kk', 'konfirmasiKk')->name('pendataan-otomatis.konfirmasi-kk');
    Route::post('/kirim', 'kirim')->name('pendataan-otomatis.kirim');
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

// [PROPOSED] Rute akun untuk mengganti kata sandi, termasuk kata sandi awal.
Route::middleware(['auth', 'akun.aktif'])->group(function (): void {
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
Route::get('/ketua-rt/dashboard', [KetuaRtDashboardController::class, 'index'])
    ->middleware(['auth', 'akun.aktif', 'peran:KetuaRT', 'sandi.awal'])
    ->name('ketua-rt.dashboard');

Route::middleware(['auth', 'sandi.awal'])->group(function (): void {
    Route::get('/pendataan', [PendataanController::class, 'create'])->name('pendataan.create');
    Route::post('/pendataan', [PendataanController::class, 'store'])->name('pendataan.store');
    Route::get('/pendataan/{pengajuan:id_pengajuan}/status', [PendataanController::class, 'status'])->name('pendataan.status');
    Route::post('/pendataan/{pengajuan:id_pengajuan}/setujui', [PendataanController::class, 'approve'])->name('pendataan.approve');
    Route::post('/pendataan/{pengajuan:id_pengajuan}/revisi', [PendataanController::class, 'requestRevision'])->name('pendataan.revisi');
    Route::post('/pendataan/{pengajuan:id_pengajuan}/tolak', [PendataanController::class, 'reject'])->name('pendataan.tolak');
});

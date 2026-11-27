<?php

use App\Http\Controllers\PendataanController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/pendataan', [PendataanController::class, 'create'])->name('pendataan.create');
    Route::post('/pendataan', [PendataanController::class, 'store'])->name('pendataan.store');
    Route::get('/pendataan/{pengajuan:id_pengajuan}/status', [PendataanController::class, 'status'])->name('pendataan.status');
    Route::post('/pendataan/{pengajuan:id_pengajuan}/setujui', [PendataanController::class, 'approve'])->name('pendataan.approve');
});

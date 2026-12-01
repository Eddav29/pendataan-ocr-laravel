<?php

declare(strict_types=1);

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\Penduduk;
use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('notifikasi database hanya dapat dibaca pemiliknya dan mark all read berfungsi', function () {
    $penduduk = Penduduk::factory()->create();
    $pendudukWarga = Penduduk::factory()->create();
    $warga = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $pendudukWarga->id_penduduk,
        'id_penduduk' => $penduduk->id_penduduk,
    ]);
    $pendudukLain = Penduduk::factory()->create();
    $wargaLain = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $pendudukLain->id_penduduk,
    ]);

    $warga->notify(new InAppNotification(
        'Pengajuan dikirim',
        'Pengajuan Anda telah diterima.',
        '/pendataan/status',
        'pendataan_dikirim_test',
    ));

    $notifikasi = $warga->notifications()->firstOrFail();

    $this->actingAs($wargaLain)
        ->post(route('notifikasi.baca', $notifikasi->id))
        ->assertNotFound();

    $this->actingAs($warga)
        ->get(route('notifikasi.index'))
        ->assertOk()
        ->assertSee('Pengajuan dikirim');

    $this->actingAs($warga)
        ->post(route('notifikasi.baca', $notifikasi->id))
        ->assertRedirect();

    $this->assertNotNull($warga->notifications()->firstOrFail()->read_at);

    $warga->notify(new InAppNotification(
        'Notifikasi kedua',
        'Belum dibaca.',
        null,
        'test_kedua',
    ));

    $this->actingAs($warga)
        ->post(route('notifikasi.baca-semua'))
        ->assertRedirect();

    expect($warga->unreadNotifications()->count())->toBe(0);
});

test('ketua rt dapat membuka laporan dan export csv hanya dengan role yang benar', function () {
    $ketua = User::factory()->ketuaRt()->create([
        'status_aktif' => StatusAkun::Aktif,
    ]);
    Penduduk::factory()->count(3)->create();

    $this->actingAs($ketua)
        ->get(route('ketua-rt.laporan.index'))
        ->assertOk()
        ->assertSee('Ringkasan Kependudukan')
        ->assertSee('Penduduk');

    $this->actingAs($ketua)
        ->get(route('ketua-rt.laporan.export'))
        ->assertOk()
        ->assertHeader('content-disposition');

    $warga = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
    ]);

    $response = $this->withSession(['wajib_ganti_kata_sandi' => false])
        ->actingAs($warga)
        ->get(route('ketua-rt.laporan.index'));
    $response->assertRedirect(route('login'));
});

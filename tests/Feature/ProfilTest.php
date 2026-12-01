<?php

declare(strict_types=1);

use App\Enums\StatusAkun;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('warga dan ketua rt dapat melihat halaman profil bersama', function () {
    $warga = User::factory()->create(['id_penduduk' => Penduduk::factory()]);

    foreach ([$warga, User::factory()->ketuaRt()->create()] as $user) {
        $this->actingAs($user)
            ->get(route('akun.profil'))
            ->assertOk()
            ->assertSee('Profil Akun')
            ->assertSee('Keamanan akun');
    }
});

test('pengguna dapat memperbarui nama dan email dengan validasi unik', function () {
    $user = User::factory()->ketuaRt()->create();

    $this->actingAs($user)
        ->put(route('akun.profil.perbarui'), [
            'nama' => 'Nama Profil Sintetis',
            'email' => 'profil.sintetis@example.test',
        ])
        ->assertRedirect(route('akun.profil'))
        ->assertSessionHas('status', 'Profil berhasil diperbarui.');

    expect($user->fresh()->nama)->toBe('Nama Profil Sintetis')
        ->and($user->fresh()->email)->toBe('profil.sintetis@example.test');
});

test('email profil tidak boleh digunakan akun lain', function () {
    $user = User::factory()->ketuaRt()->create();
    $lain = User::factory()->create();

    $this->actingAs($user)
        ->put(route('akun.profil.perbarui'), [
            'nama' => $user->nama,
            'email' => $lain->email,
        ])
        ->assertSessionHasErrors('email');
});

test('penggantian password profil menolak password saat ini yang salah', function () {
    $user = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($user)
        ->put(route('akun.kata-sandi.perbarui'), [
            'kata_sandi_saat_ini' => 'password-salah',
            'password' => 'PasswordBaru!123',
            'password_confirmation' => 'PasswordBaru!123',
        ])
        ->assertSessionHasErrors('kata_sandi_saat_ini');
});

test('profil tidak dapat diakses tanpa autentikasi', function () {
    $this->get(route('akun.profil'))->assertRedirect(route('login'));
});

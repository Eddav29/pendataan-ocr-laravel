<?php

declare(strict_types=1);

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('ketua rt can search residents without accounts and nik is masked', function () {
    $ketua = User::factory()->ketuaRt()->create();
    Penduduk::factory()->create(['nama_lengkap' => 'Siti Bebas', 'nik' => '3573011234567890']);
    $terhubung = Penduduk::factory()->create(['nama_lengkap' => 'Sudah Punya Akun']);
    User::factory()->create(['id_penduduk' => $terhubung->id_penduduk]);
    $terarsip = Penduduk::factory()->create(['nama_lengkap' => 'Penduduk Arsip']);
    $terarsip->delete();

    $response = $this->actingAs($ketua)
        ->getJson(route('ketua-rt.akun.cari-penduduk', ['q' => 'Siti']))
        ->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.label'))->toBe('Siti Bebas')
        ->and($response->json('data.0.keterangan'))->toContain('3573************')
        ->and($response->json('data.0.keterangan'))->not->toContain('3573011234567890');

    $this->actingAs(User::factory()->create(['id_penduduk' => Penduduk::factory()]))
        ->getJson(route('ketua-rt.akun.cari-penduduk'))
        ->assertForbidden();
});

test('ketua rt can create an account with hashed password and audit trail', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $penduduk = Penduduk::factory()->create();

    $this->actingAs($ketua)->post(route('ketua-rt.akun.store'), [
        'nama' => 'Akun Baru',
        'email' => 'Akun.Baru@Example.Test',
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Aktif->value,
        'id_penduduk' => $penduduk->id_penduduk,
        'password' => 'Rahasia123!',
        'password_confirmation' => 'Rahasia123!',
    ])->assertRedirect(route('ketua-rt.akun.index'));

    $akun = User::query()->where('email', 'akun.baru@example.test')->firstOrFail();
    expect($akun->role_user)->toBe(RoleUser::Warga)
        ->and($akun->id_penduduk)->toBe($penduduk->id_penduduk)
        ->and(Hash::check('Rahasia123!', $akun->getAuthPassword()))->toBeTrue();

    $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'akun.dibuat', 'target_id' => $akun->id_user]);
});

test('account create rejects duplicate email, duplicate resident, and warga without resident', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $penduduk = Penduduk::factory()->create();
    $terpakai = Penduduk::factory()->create();
    User::factory()->create(['id_penduduk' => $terpakai->id_penduduk]);

    $dasar = [
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Aktif->value,
        'password' => 'Rahasia123!',
        'password_confirmation' => 'Rahasia123!',
    ];

    $this->actingAs($ketua)->post(route('ketua-rt.akun.store'), [
        ...$dasar,
        'nama' => 'A', 'email' => $ketua->email, 'id_penduduk' => $penduduk->id_penduduk,
    ])->assertSessionHasErrors('email');

    $this->actingAs($ketua)->post(route('ketua-rt.akun.store'), [
        ...$dasar,
        'nama' => 'B', 'email' => 'b@example.test', 'id_penduduk' => $terpakai->id_penduduk,
    ])->assertSessionHasErrors('id_penduduk');

    $this->actingAs($ketua)->post(route('ketua-rt.akun.store'), [
        ...$dasar,
        'nama' => 'C', 'email' => 'c@example.test', 'id_penduduk' => null,
    ])->assertSessionHasErrors('id_penduduk');
});

test('update bumps session version and cannot demote or deactivate the last active ketua rt', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $warga = User::factory()->create(['id_penduduk' => Penduduk::factory()]);

    $this->actingAs($ketua)->put(route('ketua-rt.akun.update', $warga->id_user), [
        'nama' => 'Nama Baru',
        'email' => $warga->email,
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Nonaktif->value,
        'id_penduduk' => $warga->id_penduduk,
    ])->assertRedirect(route('ketua-rt.akun.index'));

    expect($warga->fresh()->nama)->toBe('Nama Baru')
        ->and($warga->fresh()->status_aktif)->toBe(StatusAkun::Nonaktif)
        ->and($warga->fresh()->session_version)->toBe(1);

    $this->actingAs($ketua)->put(route('ketua-rt.akun.update', $ketua->id_user), [
        'nama' => $ketua->nama,
        'email' => $ketua->email,
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Nonaktif->value,
    ])->assertSessionHasErrors();

    expect($ketua->fresh()->role_user)->toBe(RoleUser::KetuaRT)
        ->and($ketua->fresh()->status_aktif)->toBe(StatusAkun::Aktif);
});

test('secretary account can only change name and email from the account page', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $sekretaris = User::factory()->sekretaris()->create(['id_penduduk' => Penduduk::factory()]);

    $this->actingAs($ketua)->put(route('ketua-rt.akun.update', $sekretaris->id_user), [
        'nama' => 'Sekretaris Baru',
        'email' => $sekretaris->email,
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Nonaktif->value,
        'id_penduduk' => null,
    ])->assertRedirect(route('ketua-rt.akun.index'));

    $segar = $sekretaris->fresh();
    expect($segar->nama)->toBe('Sekretaris Baru')
        ->and($segar->role_user)->toBe(RoleUser::Sekretaris)
        ->and($segar->status_aktif)->toBe(StatusAkun::Aktif)
        ->and($segar->id_penduduk)->not->toBeNull();

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $sekretaris->id_user), [
        'kata_sandi_saat_ini' => 'password',
    ])->assertSessionHasErrors('akun');
});

test('delete requires the ketua rt password and rejects accounts with own submission history', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $tanpaRiwayat = User::factory()->create(['id_penduduk' => Penduduk::factory()]);
    $denganRiwayat = User::factory()->create(['id_penduduk' => Penduduk::factory()]);
    DB::table('pengajuan_pendataan')->insert([
        'id_user' => $denganRiwayat->id_user,
        'jenis_pengajuan' => 'TambahAnggota',
        'status' => 'Pending',
        'tanggal_pengajuan' => now(),
    ]);

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $tanpaRiwayat->id_user), [])
        ->assertSessionHasErrors('kata_sandi_saat_ini');
    $this->assertDatabaseHas('users', ['id_user' => $tanpaRiwayat->id_user]);

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $denganRiwayat->id_user), [
        'kata_sandi_saat_ini' => 'password',
    ])->assertSessionHasErrors('akun');
    $this->assertDatabaseHas('users', ['id_user' => $denganRiwayat->id_user]);

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $ketua->id_user), [
        'kata_sandi_saat_ini' => 'password',
    ])->assertSessionHasErrors('akun');
    $this->assertDatabaseHas('users', ['id_user' => $ketua->id_user]);

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $tanpaRiwayat->id_user), [
        'kata_sandi_saat_ini' => 'password',
    ])->assertRedirect(route('ketua-rt.akun.index'));
    $this->assertDatabaseMissing('users', ['id_user' => $tanpaRiwayat->id_user]);
    $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'akun.dihapus', 'target_id' => $tanpaRiwayat->id_user]);
});

test('account index shows create action and role filter for ketua rt', function () {
    $ketua = User::factory()->ketuaRt()->create();

    $this->actingAs($ketua)->get(route('ketua-rt.akun.index'))
        ->assertOk()
        ->assertSee('Tambah Akun')
        ->assertSee(route('ketua-rt.akun.create'))
        ->assertSee('name="role"', false)
        ->assertSee(route('ketua-rt.akun.edit', $ketua->id_user));
});

test('account detail shows edit and password-confirmed delete for non-secretary', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $warga = User::factory()->create(['id_penduduk' => Penduduk::factory()]);
    $sekretaris = User::factory()->sekretaris()->create(['id_penduduk' => Penduduk::factory()]);

    $this->actingAs($ketua)->get(route('ketua-rt.akun.show', $warga->id_user))
        ->assertOk()
        ->assertSee(route('ketua-rt.akun.edit', $warga->id_user))
        ->assertSee('name="kata_sandi_saat_ini"', false)
        ->assertSee('action="'.route('ketua-rt.akun.destroy', $warga->id_user).'"', false);

    $this->actingAs($ketua)->get(route('ketua-rt.akun.show', $sekretaris->id_user))
        ->assertOk()
        ->assertSee('Manajemen Sekretaris')
        ->assertDontSee('action="'.route('ketua-rt.akun.destroy', $sekretaris->id_user).'"', false);
});

test('account form renders combobox for resident search', function () {
    $ketua = User::factory()->ketuaRt()->create();

    $this->actingAs($ketua)->get(route('ketua-rt.akun.create'))
        ->assertOk()
        ->assertSee('data-combobox', false)
        ->assertSee(route('ketua-rt.akun.cari-penduduk'), false)
        ->assertSee('data-combobox-input', false);
});

<?php

declare(strict_types=1);

use App\Enums\StatusAkun;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\User;
use App\Models\Wilayah;

function ketuaRtUntukCrud(): User
{
    return User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
}

it('ketua rt dapat menambah penduduk dengan KK dari wilayah yang sama', function () {
    $wilayah = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $wilayah->id_wilayah]);

    $response = $this->actingAs(ketuaRtUntukCrud())->post(route('ketua-rt.penduduk.store'), [
        'nik' => '9900000000000001',
        'nama_lengkap' => 'Penduduk Sintetis Tambah',
        'tempat_lahir' => 'Kota Uji',
        'tanggal_lahir' => '1995-01-02',
        'jenis_kelamin' => 'Laki-laki',
        'status_perkawinan' => 'Belum Kawin',
        'status_hunian' => 'Tetap',
        'id_wilayah' => $wilayah->id_wilayah,
        'id_kk' => $kk->id_kk,
        'role_kk' => 'Anggota',
        'golongan_darah' => 'O',
        'kewarganegaraan' => 'WNI',
    ]);

    $response->assertRedirect(route('ketua-rt.dashboard', ['bagian' => 'penduduk']));
    $this->assertDatabaseHas('penduduk', ['nik' => '9900000000000001', 'id_kk' => $kk->id_kk]);
});

it('menolak edit penduduk yang membuat kepala keluarga kedua', function () {
    $wilayah = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $wilayah->id_wilayah]);
    Penduduk::factory()->kepalaKeluarga()->create([
        'id_kk' => $kk->id_kk,
    ]);
    $anggota = Penduduk::factory()->create([
        'id_kk' => $kk->id_kk,
        'role_kk' => 'Anggota',
    ]);

    $this->actingAs(ketuaRtUntukCrud())
        ->put(route('ketua-rt.penduduk.update', $anggota), [
            'nik' => $anggota->nik,
            'nama_lengkap' => $anggota->nama_lengkap,
            'tempat_lahir' => $anggota->tempat_lahir,
            'tanggal_lahir' => $anggota->tanggal_lahir->format('Y-m-d'),
            'jenis_kelamin' => $anggota->jenis_kelamin->value,
            'status_perkawinan' => $anggota->status_perkawinan->value,
            'status_hunian' => 'Tetap',
            'id_wilayah' => $wilayah->id_wilayah,
            'id_kk' => $kk->id_kk,
            'role_kk' => 'KepalaKeluarga',
        ])
        ->assertSessionHasErrors('role_kk');

    expect($anggota->fresh()->role_kk->value)->toBe('Anggota');
});

it('menolak NIK duplikat pada tambah penduduk', function () {
    $penduduk = Penduduk::factory()->create(['nik' => '9900000000000002']);

    $response = $this->actingAs(ketuaRtUntukCrud())->post(route('ketua-rt.penduduk.store'), [
        'nik' => $penduduk->nik,
        'nama_lengkap' => 'Duplikat Sintetis',
        'tempat_lahir' => 'Kota Uji',
        'tanggal_lahir' => '1995-01-02',
        'jenis_kelamin' => 'Laki-laki',
        'status_perkawinan' => 'Belum Kawin',
        'status_hunian' => 'Kos',
        'id_wilayah' => Wilayah::factory()->create()->id_wilayah,
    ]);

    $response->assertSessionHasErrors('nik');
});

it('detail penduduk menjaga masking NIK', function () {
    $penduduk = Penduduk::factory()->create(['nik' => '9900000000000003']);

    $this->actingAs(ketuaRtUntukCrud())
        ->get(route('ketua-rt.penduduk.show', $penduduk))
        ->assertOk()
        ->assertDontSee('9900000000000003')
        ->assertSee('9900************');
});

it('ketua rt dapat mengedit field penduduk tanpa mengubah NIK', function () {
    $penduduk = Penduduk::factory()->kontrakKos()->create(['nik' => '9900000000000004']);

    $response = $this->actingAs(ketuaRtUntukCrud())->put(route('ketua-rt.penduduk.update', $penduduk), [
        'nik' => $penduduk->nik,
        'nama_lengkap' => 'Nama Sintetis Diperbarui',
        'tempat_lahir' => $penduduk->tempat_lahir,
        'tanggal_lahir' => $penduduk->tanggal_lahir->format('Y-m-d'),
        'jenis_kelamin' => $penduduk->jenis_kelamin->value,
        'status_perkawinan' => $penduduk->status_perkawinan->value,
        'status_hunian' => 'Kos',
        'id_kk' => $penduduk->id_kk,
        'role_kk' => $penduduk->role_kk->value,
        'golongan_darah' => 'A',
    ]);

    $response->assertRedirect(route('ketua-rt.penduduk.show', $penduduk));
    $this->assertDatabaseHas('penduduk', ['id_penduduk' => $penduduk->id_penduduk, 'nik' => '9900000000000004', 'nama_lengkap' => 'Nama Sintetis Diperbarui']);
});

it('ketua rt dapat mengarsipkan penduduk tanpa menghapus permanen', function () {
    $penduduk = Penduduk::factory()->kontrakKos()->create(['nik' => '9900000000000005']);

    $this->actingAs(ketuaRtUntukCrud())
        ->delete(route('ketua-rt.penduduk.archive', $penduduk))
        ->assertRedirect(route('ketua-rt.dashboard', ['bagian' => 'penduduk']));

    $this->assertSoftDeleted('penduduk', ['id_penduduk' => $penduduk->id_penduduk]);
    expect(Penduduk::withTrashed()->find($penduduk->id_penduduk))->not->toBeNull();
});

it('sekretaris tidak dapat mengarsipkan penduduk', function () {
    $penduduk = Penduduk::factory()->create(['nik' => '9900000000000006']);
    $sekretaris = User::factory()->sekretaris()->create([
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $penduduk->id_penduduk,
    ]);

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => $sekretaris->session_version])
        ->actingAs($sekretaris)
        ->delete(route('ketua-rt.penduduk.archive', $penduduk))
        ->assertForbidden();

    expect(Penduduk::find($penduduk->id_penduduk))->not->toBeNull();
});

it('ketua rt dapat melihat halaman arsip penduduk', function () {
    $penduduk = Penduduk::factory()->create(['nama_lengkap' => 'Penduduk Arsip Sintetis']);
    $penduduk->delete();

    $this->actingAs(ketuaRtUntukCrud())
        ->get(route('ketua-rt.penduduk.arsip'))
        ->assertOk()
        ->assertSee('Arsip Penduduk')
        ->assertSee('Penduduk Arsip Sintetis');
});

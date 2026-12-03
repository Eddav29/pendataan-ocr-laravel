<?php

use App\Enums\JenisPengajuan;
use App\Enums\RoleKk;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function buatPengajuanValidasi(string $nik = '4444444444444444'): array
{
    $warga = User::factory()->create([
        'status_aktif' => StatusAkun::MenungguPersetujuan,
    ]);
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $pengajuan = PengajuanPendataan::create([
        'jenis_pengajuan' => JenisPengajuan::TambahAnggota,
        'status' => StatusPengajuan::Pending,
        'tanggal_pengajuan' => now(),
        'id_user' => $warga->id_user,
        'id_kk_target' => $kk->id_kk,
        'nik_aktif' => $nik,
        'kode_pengajuan' => 'PD-2026-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
    ]);
    DataUsulan::create([
        'id_pengajuan' => $pengajuan->id_pengajuan,
        'nik' => $nik,
        'nama_lengkap_usulan' => 'Pemohon Workflow',
        'tempat_lahir_usulan' => 'Malang',
        'tanggal_lahir_usulan' => '2001-02-03',
        'jenis_kelamin_usulan' => 'Perempuan',
        'status_perkawinan_usulan' => 'Belum Kawin',
        'status_hunian' => 'Tetap',
        'kk_tujuan' => $kk->id_kk,
        'wilayah_usulan' => $alamat->id_wilayah,
        'role_kk_usulan' => 'Anggota',
    ]);

    return [$pengajuan, $warga, $kk];
}

test('ketua rt dapat mencari dan melihat detail pengajuan', function () {
    [$pengajuan] = buatPengajuanValidasi();
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($ketua)
        ->get(route('ketua-rt.dashboard', [
            'bagian' => 'validasi',
            'cari' => 'Pemohon Workflow',
            'status' => 'Pending',
        ]))
        ->assertOk()
        ->assertSee('Pemohon Workflow');

    $this->actingAs($ketua)
        ->get(route('pendataan.status', $pengajuan))
        ->assertOk()
        ->assertSee('Pemohon Workflow');
});

test('warga tidak dapat melihat pengajuan milik warga lain', function () {
    [$pengajuan] = buatPengajuanValidasi();
    $wargaLain = User::factory()->create();

    $this->actingAs($wargaLain)
        ->get(route('pendataan.status', $pengajuan))
        ->assertForbidden();
});

test('ketua rt dapat meminta revisi dengan catatan', function () {
    [$pengajuan] = buatPengajuanValidasi();
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($ketua)
        ->post(route('pendataan.revisi', $pengajuan), [
            'catatan_revisi' => 'Perbaiki alamat dan tanggal lahir.',
        ])
        ->assertRedirect();

    expect($pengajuan->fresh()->status)->toBe(StatusPengajuan::Revisi);
    $this->assertDatabaseHas('revisi_pengajuan', [
        'id_pengajuan' => $pengajuan->id_pengajuan,
        'catatan' => 'Perbaiki alamat dan tanggal lahir.',
    ]);
});

test('penolakan mencegah pengajuan diproses menjadi disetujui', function () {
    [$pengajuan] = buatPengajuanValidasi();
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($ketua)
        ->post(route('pendataan.tolak', $pengajuan), [
            'alasan_penolakan' => 'Dokumen tidak lengkap.',
        ])
        ->assertRedirect();

    $this->actingAs($ketua)
        ->post(route('pendataan.approve', $pengajuan))
        ->assertStatus(422);

    expect(Penduduk::where('nik', '4444444444444444')->exists())->toBeFalse();
    expect($pengajuan->fresh()->status)->toBe(StatusPengajuan::Ditolak);
});

test('approval berulang tidak membuat penduduk duplikat', function () {
    [$pengajuan] = buatPengajuanValidasi();
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($ketua)
        ->post(route('pendataan.approve', $pengajuan))
        ->assertRedirect();

    expect(Penduduk::where('nik', '4444444444444444')->count())->toBe(1);

    $this->actingAs($ketua)
        ->post(route('pendataan.approve', $pengajuan))
        ->assertStatus(422);

    expect(Penduduk::where('nik', '4444444444444444')->count())->toBe(1);
});

test('kepala keluarga hanya dapat mengakses kk miliknya', function () {
    $alamat = Wilayah::factory()->create();
    $kkSendiri = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $kkLain = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $kepala = Penduduk::factory()->kepalaKeluarga()->create([
        'id_kk' => $kkSendiri->id_kk,
    ]);
    $user = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $kepala->id_penduduk,
    ]);

    $this->actingAs($user)
        ->get(route('warga.kk.show', $kkSendiri))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('warga.kk.show', $kkLain))
        ->assertForbidden();
});

test('pengguna yang sudah terhubung ke penduduk tidak dapat mengirim pendataan diri', function () {
    $alamat = Wilayah::factory()->create();
    $penduduk = Penduduk::factory()->create();
    $warga = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $penduduk->id_penduduk,
    ]);

    $this->withSession(['wajib_ganti_kata_sandi' => false])
        ->actingAs($warga)
        ->post(route('pendataan.store'), [
            'id_wilayah' => $alamat->id_wilayah,
            'nama_lengkap' => 'Tidak Boleh',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '2000-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Belum Kawin',
            'status_hunian' => 'Kos',
        ])
        ->assertStatus(422);

    expect(PengajuanPendataan::query()->count())->toBe(0);
});

test('warga tidak dapat memodifikasi KK melalui endpoint KetuaRT', function () {
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $anggota = Penduduk::factory()->create([
        'id_kk' => $kk->id_kk,
    ]);
    $warga = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $anggota->id_penduduk,
    ]);

    foreach (['keluarkan', 'pindahkan', 'kepala'] as $aksi) {
        $request = $this->withSession(['wajib_ganti_kata_sandi' => false])
            ->actingAs($warga)
            ->post(route('ketua-rt.kk.anggota.'.$aksi, [$kk->id_kk, $anggota->id_penduduk]), [
                'id_kk_tujuan' => $kk->id_kk,
            ]);

        $request->assertForbidden();
    }

    expect($anggota->fresh()->id_kk)->toBe($kk->id_kk);
});

test('ketua rt dapat memindahkan anggota ke KK baru tanpa menghapus penduduk', function () {
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $anggota = Penduduk::factory()->create([
        'id_kk' => $kk->id_kk,
    ]);
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($ketua)
        ->post(route('ketua-rt.kk.anggota.keluarkan', [$kk->id_kk, $anggota->id_penduduk]), [
            'id_kk_tujuan' => 'baru',
            'nomor_kk_baru' => '9900000000000099',
        ])
        ->assertRedirect();

    $anggota->refresh();
    $kkBaru = KartuKeluarga::query()->where('nomor_kk', '9900000000000099')->first();

    expect($kkBaru)->not->toBeNull()
        ->and($kkBaru->id_wilayah)->toBe($alamat->id_wilayah)
        ->and($anggota->id_kk)->toBe($kkBaru->id_kk)
        ->and($anggota->role_kk)->toBe(RoleKk::Anggota)
        ->and(Penduduk::withTrashed()->whereKey($anggota->id_penduduk)->exists())->toBeTrue();
});

test('gagal memindahkan kepala keluarga membatalkan pembuatan KK baru', function () {
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $kepala = Penduduk::factory()->kepalaKeluarga()->create([
        'id_kk' => $kk->id_kk,
    ]);
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($ketua)
        ->post(route('ketua-rt.kk.anggota.pindahkan', [$kk->id_kk, $kepala->id_penduduk]), [
            'id_kk_tujuan' => 'baru',
            'nomor_kk_baru' => '9900000000000088',
        ])
        ->assertStatus(422);

    expect(KartuKeluarga::query()->where('nomor_kk', '9900000000000088')->exists())->toBeFalse()
        ->and($kepala->fresh()->id_kk)->toBe($kk->id_kk)
        ->and($kepala->fresh()->role_kk)->toBe(RoleKk::KepalaKeluarga);
});

test('kepala keluarga tidak dapat dikeluarkan atau dipindahkan tanpa pergantian', function () {
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $kkTujuan = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $kepala = Penduduk::factory()->kepalaKeluarga()->create([
        'id_kk' => $kk->id_kk,
    ]);
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->withSession(['wajib_ganti_kata_sandi' => false])
        ->actingAs($ketua)
        ->post(route('ketua-rt.kk.anggota.keluarkan', [$kk->id_kk, $kepala->id_penduduk]))
        ->assertSessionHasErrors('id_kk_tujuan');

    $this->withSession(['wajib_ganti_kata_sandi' => false])
        ->actingAs($ketua)
        ->post(route('ketua-rt.kk.anggota.pindahkan', [$kk->id_kk, $kepala->id_penduduk]), [
            'id_kk_tujuan' => $kkTujuan->id_kk,
        ])
        ->assertStatus(422);

    expect($kepala->fresh()->id_kk)->toBe($kk->id_kk);
    expect($kepala->fresh()->role_kk)->toBe(RoleKk::KepalaKeluarga);
});

test('kepala keluarga dapat mengajukan anggota baru tanpa membuat penduduk langsung', function () {
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);
    $kepala = Penduduk::factory()->kepalaKeluarga()->create([
        'id_kk' => $kk->id_kk,
    ]);
    $user = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $kepala->id_penduduk,
    ]);

    $this->actingAs($user)
        ->post(route('warga.kk.anggota.store', $kk), [
            'nik' => '5555555555555555',
            'nama_lengkap' => 'Calon Anggota Baru',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '2002-04-05',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Belum Kawin',
            'status_hunian' => 'Tetap',
            'role_kk' => 'Anggota',
        ])
        ->assertRedirect();

    $pengajuan = PengajuanPendataan::where('jenis_pengajuan', JenisPengajuan::TambahAnggota)->firstOrFail();
    expect($pengajuan->status)->toBe(StatusPengajuan::Pending);
    expect(Penduduk::where('nik', '5555555555555555')->exists())->toBeFalse();
});

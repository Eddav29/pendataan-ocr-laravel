<?php

declare(strict_types=1);

use App\Enums\JenisPengajuan;
use App\Enums\RoleKk;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Enums\StatusLayanan;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\DokumenIdentitas;
use App\Models\KartuKeluarga;
use App\Models\LayananAdministrasi;
use App\Models\LogAktivitas;
use App\Models\Penduduk;
use App\Models\PengajuanLayanan;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function akunSekretarisAktif(): array
{
    $wilayah = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $wilayah->id_wilayah]);
    $penduduk = Penduduk::factory()->kepalaKeluarga()->create(['id_kk' => $kk->id_kk]);
    $sekretaris = User::factory()->sekretaris()->create([
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $penduduk->id_penduduk,
    ]);

    return [$sekretaris, $penduduk, $kk, $wilayah];
}

function pengajuanPendataanSekretaris(User $pemohon, KartuKeluarga $kk, string $nik): PengajuanPendataan
{
    $pengajuan = PengajuanPendataan::create([
        'jenis_pengajuan' => JenisPengajuan::TambahAnggota,
        'status' => StatusPengajuan::Pending,
        'tanggal_pengajuan' => now(),
        'id_user' => $pemohon->id_user,
        'id_kk_target' => $kk->id_kk,
        'nik_aktif' => $nik,
    ]);
    DataUsulan::create([
        'id_pengajuan' => $pengajuan->id_pengajuan,
        'nik' => $nik,
        'nama_lengkap_usulan' => 'Warga Uji Sekretaris',
        'tempat_lahir_usulan' => 'Malang',
        'tanggal_lahir_usulan' => '2001-02-03',
        'jenis_kelamin_usulan' => 'Perempuan',
        'status_perkawinan_usulan' => 'Belum Kawin',
        'status_hunian' => 'Tetap',
        'kk_tujuan' => $kk->id_kk,
        'wilayah_usulan' => $kk->id_wilayah,
        'role_kk_usulan' => RoleKk::Anggota,
    ]);

    return $pengajuan;
}

function pengajuanLayananSekretaris(User $pemohon, string $kode): PengajuanLayanan
{
    return PengajuanLayanan::create([
        'kode_pengajuan' => $kode,
        'id_layanan' => LayananAdministrasi::query()->where('aktif', true)->value('id_layanan'),
        'id_pemohon' => $pemohon->id_user,
        'id_penduduk' => $pemohon->id_penduduk,
        'status' => StatusLayanan::Pending,
        'data_pengajuan' => ['keperluan' => 'Keperluan sintetis', 'keterangan' => null],
        'tanggal_pengajuan' => now(),
    ]);
}

test('ketua rt can appoint only active warga linked to a penduduk and the change is audited', function () {
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
    $penduduk = Penduduk::factory()->create();
    $calon = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $penduduk->id_penduduk,
    ]);

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($ketua)
        ->post(route('ketua-rt.sekretaris.store'), [
            'id_user' => $calon->id_user,
            'kata_sandi_saat_ini' => 'password',
        ])
        ->assertRedirect();

    expect($calon->fresh()->role_user)->toBe(RoleUser::Sekretaris)
        ->and($calon->fresh()->session_version)->toBe(1);
    $this->assertDatabaseHas('log_aktivitas', [
        'id_user' => $ketua->id_user,
        'aksi' => 'sekretaris.ditunjuk',
        'target_id' => $calon->id_user,
    ]);
});

test('warga cannot appoint a secretary and inactive or unlinked accounts cannot be appointed', function () {
    $pendudukWarga = Penduduk::factory()->create();
    $warga = User::factory()->create([
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $pendudukWarga->id_penduduk,
    ]);
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
    $pendudukCalon = Penduduk::factory()->create();
    $calon = User::factory()->create([
        'status_aktif' => StatusAkun::MenungguPersetujuan,
        'id_penduduk' => $pendudukCalon->id_penduduk,
    ]);

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($warga)
        ->post(route('ketua-rt.sekretaris.store'), [
            'id_user' => $calon->id_user,
            'kata_sandi_saat_ini' => 'password',
        ])
        ->assertForbidden();

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($ketua)
        ->post(route('ketua-rt.sekretaris.store'), [
            'id_user' => $calon->id_user,
            'kata_sandi_saat_ini' => 'password',
        ])
        ->assertStatus(422);

    expect($calon->fresh()->role_user)->toBe(RoleUser::Warga);
});

test('revoking secretary changes role, invalidates previous sessions, and creates an audit record', function () {
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
    [$sekretaris] = akunSekretarisAktif();
    $sekretaris->forceFill(['session_version' => 1])->save();

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($ketua)
        ->delete(route('ketua-rt.sekretaris.destroy', $sekretaris->id_user), [
            'kata_sandi_saat_ini' => 'password',
        ])
        ->assertRedirect();

    expect($sekretaris->fresh()->role_user)->toBe(RoleUser::Warga)
        ->and($sekretaris->fresh()->session_version)->toBe(2);
    $this->assertDatabaseHas('log_aktivitas', [
        'id_user' => $ketua->id_user,
        'aksi' => 'sekretaris.dicabut',
        'target_id' => $sekretaris->id_user,
    ]);

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 1])
        ->actingAs($sekretaris->fresh())
        ->get(route('warga.dashboard'))
        ->assertRedirect(route('login'));
});

test('sekretaris can view administrative data but cannot mutate it and retains warga household scope', function () {
    [$sekretaris, $kepala, $kk, $wilayah] = akunSekretarisAktif();
    $kkLain = KartuKeluarga::factory()->create(['id_wilayah' => $wilayah->id_wilayah]);
    $pendudukLain = Penduduk::factory()->create(['id_kk' => $kkLain->id_kk]);

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->get(route('ketua-rt.dashboard', ['bagian' => 'penduduk']))
        ->assertOk()
        ->assertDontSee('Tambah Penduduk');

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->getJson(route('ketua-rt.penduduk.data'))
        ->assertOk()
        ->assertJsonPath('data.0.can_manage', false)
        ->assertJsonMissingPath('data.0.edit_url')
        ->assertJsonMissingPath('data.0.archive_url');

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->get(route('ketua-rt.kk.show', $kkLain))
        ->assertOk()
        ->assertDontSee('Arsipkan KK')
        ->assertDontSee('Tambah Anggota');

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->get(route('ketua-rt.wilayah.index'))
        ->assertOk()
        ->assertDontSee('Tambah wilayah')
        ->assertDontSee('Koreksi');

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->get(route('warga.kk.show', $kk))
        ->assertOk();

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->get(route('warga.kk.show', $kkLain))
        ->assertForbidden();

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->get(route('ketua-rt.penduduk.edit', $pendudukLain))
        ->assertForbidden();

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->delete(route('ketua-rt.kk.archive', $kkLain->id_kk), [
            'alasan_arsip' => 'salah_input',
            'kata_sandi_saat_ini' => 'password',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('log_aktivitas', [
        'id_user' => $sekretaris->id_user,
        'aksi' => 'sekretaris.akses_baca',
    ]);
});

test('secretary can decide pendataan but cannot decide their own submission', function () {
    [$sekretaris, , $kk] = akunSekretarisAktif();
    $pemohon = User::factory()->create(['status_aktif' => StatusAkun::MenungguPersetujuan]);
    $pengajuan = pengajuanPendataanSekretaris($pemohon, $kk, '7777777777777777');

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->post(route('pendataan.approve', $pengajuan))
        ->assertRedirect();

    expect($pengajuan->fresh()->status)->toBe(StatusPengajuan::Disetujui);
    $this->assertDatabaseHas('log_aktivitas', [
        'id_user' => $sekretaris->id_user,
        'aksi' => 'pengajuan_disetujui',
        'target_id' => $pengajuan->id_pengajuan,
    ]);

    $pengajuanSendiri = pengajuanPendataanSekretaris($sekretaris, $kk, '8888888888888888');
    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->post(route('pendataan.tolak', $pengajuanSendiri), [
            'alasan_penolakan' => 'Alasan sintetis.',
        ])
        ->assertForbidden();
});

test('secretary can complete service requests and download private documents with audit logs', function () {
    [$sekretaris] = akunSekretarisAktif();
    $pendudukPemohon = Penduduk::factory()->create();
    $pemohon = User::factory()->create([
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $pendudukPemohon->id_penduduk,
    ]);
    $pengajuan = pengajuanLayananSekretaris($pemohon, 'ADM-2026-SEC-00001');
    Storage::fake('identitas');

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->post(route('ketua-rt.layanan.proses', $pengajuan))
        ->assertRedirect();
    expect($pengajuan->fresh()->status)->toBe(StatusLayanan::Diproses);

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->post(route('ketua-rt.layanan.selesai', $pengajuan), [
            'catatan_penyelesaian' => 'Selesai oleh petugas administrasi.',
            'dokumen_keluaran' => UploadedFile::fake()->create('dokumen-keluaran.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();
    expect($pengajuan->fresh()->status)->toBe(StatusLayanan::Selesai);

    $dokumen = $pengajuan->fresh()->dokumen()->where('jenis', 'keluaran')->firstOrFail();
    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->get(route('ketua-rt.layanan.dokumen', [$pengajuan->id_pengajuan_layanan, $dokumen->id_dokumen_layanan]))
        ->assertOk();

    $this->assertDatabaseHas('log_aktivitas', [
        'id_user' => $sekretaris->id_user,
        'aksi' => 'layanan_mulai_diproses',
        'target_id' => $pengajuan->id_pengajuan_layanan,
    ]);
    $this->assertDatabaseHas('log_aktivitas', [
        'id_user' => $sekretaris->id_user,
        'aksi' => 'layanan_diselesaikan',
        'target_id' => $pengajuan->id_pengajuan_layanan,
    ]);
    $this->assertDatabaseHas('log_aktivitas', [
        'id_user' => $sekretaris->id_user,
        'aksi' => 'dokumen_layanan.diunduh',
        'target_id' => $dokumen->id_dokumen_layanan,
    ]);
});

test('secretary identity document downloads are private and logged', function () {
    [$sekretaris, , $kk] = akunSekretarisAktif();
    $pemohon = User::factory()->create(['status_aktif' => StatusAkun::MenungguPersetujuan]);
    $pengajuan = pengajuanPendataanSekretaris($pemohon, $kk, '9999999999999999');
    $lokasi = 'dokumen/'.$pengajuan->id_pengajuan.'/synthetic-document.jpg';
    Storage::fake('identitas');
    Storage::disk('identitas')->put($lokasi, 'synthetic image bytes');
    $dokumen = DokumenIdentitas::create([
        'id_pengajuan' => $pengajuan->id_pengajuan,
        'jenis_dokumen' => 'KTP',
        'nomor_dokumen' => '9999999999999999',
        'lokasi_berkas' => $lokasi,
        'waktu_unggah' => now(),
    ]);

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs($sekretaris)
        ->get(route('ketua-rt.pengajuan.dokumen', [$pengajuan->id_pengajuan, $dokumen->id_dokumen]))
        ->assertOk();

    $this->assertDatabaseHas('log_aktivitas', [
        'id_user' => $sekretaris->id_user,
        'aksi' => 'dokumen_identitas.diunduh',
        'target_id' => $dokumen->id_dokumen,
    ]);
    expect(json_encode(LogAktivitas::query()->where('aksi', 'dokumen_identitas.diunduh')->firstOrFail()->nilai_baru))
        ->not->toContain('9999999999999999');
});

test('secretary search returns only active warga accounts linked to a penduduk', function () {
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
    $penduduk = Penduduk::factory()->create(['nik' => '3573011234567890']);
    $calon = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $penduduk->id_penduduk,
        'nama' => 'Calon Sekretaris',
    ]);
    User::factory()->create(['status_aktif' => StatusAkun::MenungguPersetujuan, 'id_penduduk' => Penduduk::factory()]);
    User::factory()->create(['status_aktif' => StatusAkun::Aktif, 'id_penduduk' => null]);
    User::factory()->sekretaris()->create();

    $response = $this->actingAs($ketua)
        ->getJson(route('ketua-rt.sekretaris.cari-penduduk', ['q' => 'Calon']))
        ->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.id'))->toBe($calon->id_user)
        ->and($response->json('data.0.keterangan'))->toContain('3573************')
        ->and($response->json('data.0.keterangan'))->not->toContain('3573011234567890');

    $this->withSession(['wajib_ganti_kata_sandi' => false, 'session_version' => 0])
        ->actingAs(User::factory()->create(['id_penduduk' => Penduduk::factory()]))
        ->getJson(route('ketua-rt.sekretaris.cari-penduduk'))
        ->assertForbidden();
});

test('secretary page has add dialog with resident combobox', function () {
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($ketua)->get(route('ketua-rt.sekretaris.index'))
        ->assertOk()
        ->assertSee('Tambah Sekretaris')
        ->assertSee('data-combobox', false)
        ->assertSee(route('ketua-rt.sekretaris.cari-penduduk'), false)
        ->assertSee('name="kata_sandi_saat_ini"', false);
});

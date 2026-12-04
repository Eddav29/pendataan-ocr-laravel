<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\KartuKeluarga;
use App\Models\LogAktivitas;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KartuKeluargaManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_ketua_rt_can_open_standalone_kk_management(): void
    {
        $penduduk = Penduduk::factory()->create();
        $warga = User::factory()->create(['id_penduduk' => $penduduk->id_penduduk]);

        $this->actingAs($warga)
            ->get(route('ketua-rt.kk.create'))
            ->assertForbidden();

        $this->actingAs($warga)
            ->post(route('ketua-rt.kk.store'), ['id_wilayah' => Wilayah::factory()->create()->id_wilayah])
            ->assertForbidden();
    }

    public function test_ketua_rt_can_create_a_standalone_kk_without_number_and_warga_sees_reminder(): void
    {
        $ketua = User::factory()->ketuaRt()->create();
        $wilayah = Wilayah::factory()->create();

        $this->actingAs($ketua)
            ->get(route('ketua-rt.kk.create'))
            ->assertOk()
            ->assertSee('Nomor KK');

        $this->actingAs($ketua)
            ->post(route('ketua-rt.kk.store'), ['id_wilayah' => $wilayah->id_wilayah])
            ->assertRedirect();

        $kk = KartuKeluarga::query()->where('id_wilayah', $wilayah->id_wilayah)->firstOrFail();
        $this->assertNull($kk->nomor_kk);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'kk.dibuat',
            'target_id' => $kk->id_kk,
        ]);

        $kepala = Penduduk::factory()->kepalaKeluarga()->create(['id_kk' => $kk->id_kk]);
        $warga = User::factory()->create(['id_penduduk' => $kepala->id_penduduk]);

        $this->actingAs($warga)
            ->get(route('warga.kk.show', $kk))
            ->assertOk()
            ->assertSee('Nomor KK belum tercatat')
            ->assertSee('diminta menyampaikan nomornya kepada Ketua RT');
    }

    public function test_public_registration_can_request_a_new_kk_without_number(): void
    {
        $wilayah = Wilayah::factory()->create();

        $this->withSession([
            'pendataan_otomatis' => [
                'id_wilayah' => $wilayah->id_wilayah,
                'status_hunian' => 'Tetap',
                'pilihan_kk' => 'baru',
                'konfirmasi' => true,
            ],
        ])->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $wilayah->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'baru',
            'jenis_dokumen' => 'KTP',
            'nik' => '9900000000000021',
            'nama_lengkap' => 'Warga Uji Tanpa Nomor KK',
            'tempat_lahir' => 'Kota Uji',
            'tanggal_lahir' => '1998-01-02',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Belum Kawin',
            'role_kk' => 'KepalaKeluarga',
            'kategori_penghuni' => 'Pekerja',
            'email' => 'tanpa.nomor.kk@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect();

        $usulan = DataUsulan::query()->firstOrFail();
        $this->assertNull($usulan->nomor_kk_usulan);
    }

    public function test_duplicate_number_is_rejected_even_when_the_existing_kk_is_archived(): void
    {
        $kk = KartuKeluarga::factory()->create(['nomor_kk' => '9900000000000011']);
        $kk->delete();
        $ketua = User::factory()->ketuaRt()->create();
        $wilayah = Wilayah::factory()->create();

        $this->actingAs($ketua)
            ->from(route('ketua-rt.kk.create'))
            ->post(route('ketua-rt.kk.store'), [
                'id_wilayah' => $wilayah->id_wilayah,
                'nomor_kk' => '9900000000000011',
            ])
            ->assertSessionHasErrors('nomor_kk');

        $this->assertSame(1, KartuKeluarga::withTrashed()->where('nomor_kk', '9900000000000011')->count());
    }

    public function test_ketua_rt_can_update_kk_number_with_reason_and_audited_masked_values(): void
    {
        $kk = KartuKeluarga::factory()->create(['nomor_kk' => '9900000000000012']);
        $ketua = User::factory()->ketuaRt()->create();

        $this->actingAs($ketua)
            ->put(route('ketua-rt.kk.nomor.update', $kk->id_kk), [
                'nomor_kk' => '9900000000000013',
                'alasan_perubahan' => 'Koreksi salah input',
            ])
            ->assertRedirect();

        $this->assertSame('9900000000000013', $kk->fresh()->nomor_kk);
        $log = LogAktivitas::query()->where('aksi', 'kk.nomor_diperbarui')->firstOrFail();
        $this->assertSame('9900************', $log->nilai_lama['nomor_kk']);
        $this->assertSame('9900************', $log->nilai_baru['nomor_kk']);
        $this->assertStringNotContainsString('9900000000000012', json_encode($log->nilai_lama, JSON_THROW_ON_ERROR));
    }

    public function test_archive_requires_reason_and_password_and_stores_archive_history(): void
    {
        $kk = KartuKeluarga::factory()->create(['nomor_kk' => '9900000000000014']);
        $ketua = User::factory()->ketuaRt()->create();

        $this->actingAs($ketua)
            ->from(route('ketua-rt.kk.show', $kk))
            ->delete(route('ketua-rt.kk.archive', $kk->id_kk), [
                'alasan_arsip' => 'lainnya',
                'kata_sandi_saat_ini' => 'password',
            ])
            ->assertSessionHasErrors('catatan_arsip');

        $this->actingAs($ketua)
            ->from(route('ketua-rt.kk.show', $kk))
            ->delete(route('ketua-rt.kk.archive', $kk->id_kk), [
                'alasan_arsip' => 'salah_input',
                'kata_sandi_saat_ini' => 'salah',
            ])
            ->assertSessionHasErrors('kata_sandi_saat_ini');

        $this->actingAs($ketua)
            ->delete(route('ketua-rt.kk.archive', $kk->id_kk), [
                'alasan_arsip' => 'kk_ganda',
                'kata_sandi_saat_ini' => 'password',
            ])
            ->assertRedirect(route('ketua-rt.kk.arsip'));

        $this->assertSoftDeleted('kartu_keluarga', ['id_kk' => $kk->id_kk]);
        $this->assertDatabaseHas('kartu_keluarga', [
            'id_kk' => $kk->id_kk,
            'deleted_by' => $ketua->id_user,
            'deletion_reason' => 'kk_ganda',
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'kk.diarsipkan',
            'target_id' => $kk->id_kk,
        ]);
        $this->actingAs($ketua)
            ->get(route('ketua-rt.kk.arsip'))
            ->assertOk()
            ->assertSee('KK ganda');
        $this->actingAs($ketua)
            ->get(route('ketua-rt.kk.arsip.show', $kk->id_kk))
            ->assertOk()
            ->assertSee('KK diarsipkan')
            ->assertSee('KK ganda')
            ->assertSee($ketua->nama);
    }

    public function test_kk_with_active_members_or_pending_submission_cannot_be_archived(): void
    {
        $kkDenganAnggota = KartuKeluarga::factory()->create();
        Penduduk::factory()->create(['id_kk' => $kkDenganAnggota->id_kk]);
        $kkDenganPengajuan = KartuKeluarga::factory()->create();
        $warga = User::factory()->create();
        $pengajuan = PengajuanPendataan::create([
            'jenis_pengajuan' => JenisPengajuan::TambahAnggota,
            'status' => StatusPengajuan::Pending,
            'tanggal_pengajuan' => now(),
            'id_user' => $warga->id_user,
            'id_kk_target' => $kkDenganPengajuan->id_kk,
        ]);
        DataUsulan::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'kk_tujuan' => $kkDenganPengajuan->id_kk,
        ]);
        $ketua = User::factory()->ketuaRt()->create();
        $request = ['alasan_arsip' => 'salah_input', 'kata_sandi_saat_ini' => 'password'];

        $this->actingAs($ketua)
            ->from(route('ketua-rt.kk.show', $kkDenganAnggota))
            ->delete(route('ketua-rt.kk.archive', $kkDenganAnggota->id_kk), $request)
            ->assertSessionHasErrors('kartu_keluarga');
        $this->actingAs($ketua)
            ->from(route('ketua-rt.kk.show', $kkDenganPengajuan))
            ->delete(route('ketua-rt.kk.archive', $kkDenganPengajuan->id_kk), $request)
            ->assertSessionHasErrors('kartu_keluarga');

        $this->assertNotSoftDeleted('kartu_keluarga', ['id_kk' => $kkDenganAnggota->id_kk]);
        $this->assertNotSoftDeleted('kartu_keluarga', ['id_kk' => $kkDenganPengajuan->id_kk]);
    }

    public function test_archived_kk_cannot_be_used_for_new_member_operations(): void
    {
        $kk = KartuKeluarga::factory()->create();
        $kk->delete();
        $ketua = User::factory()->ketuaRt()->create();

        $this->actingAs($ketua)
            ->get(route('ketua-rt.kk.anggota.create', $kk->id_kk))
            ->assertNotFound();
        $this->actingAs($ketua)
            ->post(route('ketua-rt.penduduk.store'), [
                'nik' => '9900000000000022',
                'nama_lengkap' => 'Warga Uji Arsip',
                'tempat_lahir' => 'Kota Uji',
                'tanggal_lahir' => '1995-01-02',
                'jenis_kelamin' => 'Laki-laki',
                'status_perkawinan' => 'Belum Kawin',
                'status_hunian' => 'Tetap',
                'id_kk' => $kk->id_kk,
                'role_kk' => 'Anggota',
            ])
            ->assertSessionHasErrors('id_kk');

        $this->post(route('pendataan-otomatis.pilih-kk'), [
            'pilihan_kk' => 'existing',
            'id_kk' => $kk->id_kk,
        ])->assertSessionHasErrors('id_kk');
    }
}

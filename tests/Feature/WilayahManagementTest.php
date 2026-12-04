<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisPengajuan;
use App\Enums\KategoriLog;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\KartuKeluarga;
use App\Models\LogAktivitas;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WilayahManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_ketua_rt_can_manage_regions(): void
    {
        $penduduk = Penduduk::factory()->create();
        $warga = User::factory()->create(['id_penduduk' => $penduduk->id_penduduk]);

        $this->actingAs($warga)
            ->get(route('ketua-rt.wilayah.index'))
            ->assertForbidden();

        $this->actingAs($warga)
            ->post(route('ketua-rt.wilayah.store'), $this->dataAlamat())
            ->assertForbidden();
    }

    public function test_create_normalizes_region_values_and_records_an_audit_event(): void
    {
        $ketua = User::factory()->ketuaRt()->create();

        $this->actingAs($ketua)
            ->post(route('ketua-rt.wilayah.store'), $this->dataAlamat([
                'nama_jalan' => '  jALAN   melati  ',
                'nomor_rumah' => ' 12a ',
                'blok' => '   ',
            ]))
            ->assertRedirect(route('ketua-rt.wilayah.index'));

        $wilayah = Wilayah::query()->where('nama_jalan', 'Jalan Melati')->firstOrFail();
        $this->assertSame('12A', $wilayah->nomor_rumah);
        $this->assertNull($wilayah->blok);
        $this->assertSame('07', $wilayah->rt);
        $this->assertSame('06', $wilayah->rw);

        $log = LogAktivitas::query()->where('aksi', 'wilayah.dibuat')->firstOrFail();
        $this->assertSame(KategoriLog::Administratif, $log->kategori);
        $this->assertSame($wilayah->id_wilayah, $log->target_id);
        $this->assertSame('Jalan Melati', $log->nilai_baru['nama_jalan']);
    }

    public function test_update_records_old_and_new_address_values(): void
    {
        $wilayah = Wilayah::factory()->create([
            'nama_jalan' => 'Jalan Lama',
            'nomor_rumah' => '1',
            'blok' => 'A',
            'rt' => '07',
            'rw' => '06',
        ]);
        $ketua = User::factory()->ketuaRt()->create();

        $this->actingAs($ketua)
            ->put(route('ketua-rt.wilayah.update', $wilayah->id_wilayah), $this->dataAlamat([
                'nama_jalan' => 'jalan baru',
                'nomor_rumah' => '2',
            ]))
            ->assertRedirect(route('ketua-rt.wilayah.index'));

        $log = LogAktivitas::query()->where('aksi', 'wilayah.diperbarui')->firstOrFail();
        $this->assertSame('Jalan Lama', $log->nilai_lama['nama_jalan']);
        $this->assertSame('Jalan Baru', $log->nilai_baru['nama_jalan']);
        $this->assertSame('Jalan Baru', $wilayah->fresh()->nama_jalan);
    }

    public function test_duplicate_normalized_address_is_rejected_even_after_soft_deletion(): void
    {
        $wilayah = Wilayah::factory()->create([
            'nama_jalan' => 'Jalan Melati',
            'nomor_rumah' => '12A',
            'blok' => null,
            'rt' => '07',
            'rw' => '06',
        ]);
        $wilayah->delete();

        $this->actingAs(User::factory()->ketuaRt()->create())
            ->from(route('ketua-rt.wilayah.index'))
            ->post(route('ketua-rt.wilayah.store'), $this->dataAlamat([
                'nama_jalan' => ' JALAN   MELATI ',
                'nomor_rumah' => '12a',
                'blok' => '',
            ]))
            ->assertSessionHasErrors('nama_jalan');

        $this->assertSame(1, Wilayah::withTrashed()->count());
    }

    public function test_region_management_rejects_rt_or_rw_outside_the_current_rt(): void
    {
        $ketua = User::factory()->ketuaRt()->create();

        $this->actingAs($ketua)
            ->post(route('ketua-rt.wilayah.store'), $this->dataAlamat(['rt' => '08']))
            ->assertSessionHasErrors('rt');

        $this->actingAs($ketua)
            ->post(route('ketua-rt.wilayah.store'), $this->dataAlamat(['rw' => '05']))
            ->assertSessionHasErrors('rw');

        $this->assertSame(0, Wilayah::query()->count());
    }

    public function test_region_with_active_kk_or_pending_submission_cannot_be_deleted(): void
    {
        $ketua = User::factory()->ketuaRt()->create();
        $wilayahDenganKk = Wilayah::factory()->create();
        KartuKeluarga::factory()->create(['id_wilayah' => $wilayahDenganKk->id_wilayah]);

        $this->actingAs($ketua)
            ->from(route('ketua-rt.wilayah.index'))
            ->delete(route('ketua-rt.wilayah.destroy', $wilayahDenganKk->id_wilayah))
            ->assertSessionHasErrors('wilayah');

        $wilayahDenganPengajuan = Wilayah::factory()->create();
        $pemohon = User::factory()->create();
        $pengajuan = PengajuanPendataan::create([
            'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
            'status' => StatusPengajuan::Pending,
            'tanggal_pengajuan' => now(),
            'id_user' => $pemohon->id_user,
        ]);
        DataUsulan::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'wilayah_usulan' => $wilayahDenganPengajuan->id_wilayah,
        ]);

        $this->actingAs($ketua)
            ->from(route('ketua-rt.wilayah.index'))
            ->delete(route('ketua-rt.wilayah.destroy', $wilayahDenganPengajuan->id_wilayah))
            ->assertSessionHasErrors('wilayah');

        $wilayahDenganRevisi = Wilayah::factory()->create();
        $pemohonRevisi = User::factory()->create();
        $pengajuanRevisi = PengajuanPendataan::create([
            'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
            'status' => StatusPengajuan::Revisi,
            'tanggal_pengajuan' => now(),
            'id_user' => $pemohonRevisi->id_user,
        ]);
        DataUsulan::create([
            'id_pengajuan' => $pengajuanRevisi->id_pengajuan,
            'wilayah_usulan' => $wilayahDenganRevisi->id_wilayah,
        ]);

        $this->actingAs($ketua)
            ->from(route('ketua-rt.wilayah.index'))
            ->delete(route('ketua-rt.wilayah.destroy', $wilayahDenganRevisi->id_wilayah))
            ->assertSessionHasErrors('wilayah');

        $this->assertNotSoftDeleted('wilayah', ['id_wilayah' => $wilayahDenganKk->id_wilayah]);
        $this->assertNotSoftDeleted('wilayah', ['id_wilayah' => $wilayahDenganPengajuan->id_wilayah]);
        $this->assertNotSoftDeleted('wilayah', ['id_wilayah' => $wilayahDenganRevisi->id_wilayah]);
        $this->assertSame(3, LogAktivitas::query()->where('aksi', 'wilayah.penghapusan_ditolak_dipakai')->count());
    }

    public function test_empty_region_can_be_soft_deleted_and_historical_kk_keeps_its_region(): void
    {
        $ketua = User::factory()->ketuaRt()->create();
        $wilayah = Wilayah::factory()->create();
        $kk = KartuKeluarga::factory()->create(['id_wilayah' => $wilayah->id_wilayah]);
        $kk->delete();

        $this->actingAs($ketua)
            ->delete(route('ketua-rt.wilayah.destroy', $wilayah->id_wilayah))
            ->assertRedirect(route('ketua-rt.wilayah.index'));

        $this->assertSoftDeleted('wilayah', ['id_wilayah' => $wilayah->id_wilayah]);
        $this->assertSame(
            $wilayah->id_wilayah,
            KartuKeluarga::withTrashed()->findOrFail($kk->id_kk)->wilayah?->id_wilayah,
        );
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'wilayah.dihapus',
            'target_id' => $wilayah->id_wilayah,
        ]);
    }

    public function test_soft_deleted_regions_are_rejected_by_new_address_flows(): void
    {
        $wilayah = Wilayah::factory()->create();
        $wilayah->delete();
        $warga = User::factory()->create();

        $this->post(route('pendataan-otomatis.pilih-alamat'), [
            'id_wilayah' => $wilayah->id_wilayah,
        ])->assertSessionHasErrors('id_wilayah');

        $this->actingAs($warga)
            ->post(route('pendataan.store'), ['id_wilayah' => $wilayah->id_wilayah])
            ->assertSessionHasErrors('id_wilayah');
    }

    public function test_blok_is_nullable_and_region_search_hides_deleted_or_other_rt_rows(): void
    {
        $kolomBlok = DB::selectOne("SHOW COLUMNS FROM wilayah WHERE Field = 'blok'");
        $this->assertSame('YES', $kolomBlok->Null);

        $aktif = Wilayah::factory()->create(['nama_jalan' => 'Jalan Aktif']);
        $hapus = Wilayah::factory()->create(['nama_jalan' => 'Jalan Terhapus']);
        $hapus->delete();
        Wilayah::factory()->create([
            'nama_jalan' => 'Jalan Luar',
            'rt' => '08',
            'rw' => '06',
        ]);

        $response = $this->actingAs(User::factory()->ketuaRt()->create())
            ->get(route('ketua-rt.wilayah.index', ['cari' => 'Jalan']));

        $response->assertOk()
            ->assertSee('Jalan Aktif')
            ->assertDontSee('Jalan Terhapus')
            ->assertDontSee('Jalan Luar');
    }

    /** @return array<string, string> */
    private function dataAlamat(array $override = []): array
    {
        return array_merge([
            'nama_jalan' => 'Jalan Melati',
            'nomor_rumah' => '12A',
            'blok' => 'A',
            'rt' => '07',
            'rw' => '06',
        ], $override);
    }
}

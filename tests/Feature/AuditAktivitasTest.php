<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KategoriLog;
use App\Enums\RoleKk;
use App\Models\KartuKeluarga;
use App\Models\LogAktivitas;
use App\Models\Penduduk;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditAktivitasTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_ketua_rt_can_open_the_audit_page_or_export(): void
    {
        $penduduk = Penduduk::factory()->create();
        $warga = User::factory()->create(['id_penduduk' => $penduduk->id_penduduk]);

        $this->actingAs($warga)
            ->get(route('ketua-rt.audit.index'))
            ->assertForbidden();

        $this->actingAs($warga)
            ->post(route('ketua-rt.audit.export'), ['kata_sandi_saat_ini' => 'password'])
            ->assertForbidden();
    }

    public function test_ketua_rt_can_filter_audit_logs_and_sensitive_metadata_is_not_rendered(): void
    {
        $ketua = User::factory()->ketuaRt()->create();
        $this->actingAs($ketua);
        $logger = app(AuditLogger::class);
        $logger->catat(
            KategoriLog::Pengajuan,
            'pengajuan_disetujui',
            'PengajuanPendataan',
            17,
            ['status' => 'Pending', 'alasan_penolakan' => 'alamat pribadi sintetis'],
            ['status' => 'Disetujui', 'id_penduduk' => 42],
        );
        $logger->catat(KategoriLog::Sistem, 'sistem.tidak_dipilih');

        $this->actingAs($ketua)
            ->get(route('ketua-rt.audit.index', ['aksi' => 'pengajuan_disetujui']))
            ->assertOk()
            ->assertSee('pengajuan_disetujui')
            ->assertSee('Disetujui')
            ->assertDontSee('sistem.tidak_dipilih')
            ->assertDontSee('alamat pribadi sintetis');
    }

    public function test_export_requires_password_and_writes_audit_event(): void
    {
        $ketua = User::factory()->ketuaRt()->create(['nama' => '=SUM(1,1)']);
        $this->actingAs($ketua);
        app(AuditLogger::class)->catat(KategoriLog::Administratif, 'administratif.uji');

        $response = $this->actingAs($ketua)->post(route('ketua-rt.audit.export'), [
            'kata_sandi_saat_ini' => 'password',
            'aksi' => 'administratif.uji',
        ]);

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(1,1)", $csv);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'audit.diekspor',
            'id_user' => $ketua->id_user,
        ]);

        $event = LogAktivitas::query()->where('aksi', 'audit.diekspor')->firstOrFail();
        $this->assertSame(1, $event->nilai_baru['jumlah_baris']);
        $this->assertArrayNotHasKey('kata_sandi_saat_ini', $event->nilai_baru);
    }

    public function test_kk_member_transfer_and_head_change_are_audited(): void
    {
        $kkAsal = KartuKeluarga::factory()->create();
        $kkTujuan = KartuKeluarga::factory()->create(['id_wilayah' => $kkAsal->id_wilayah]);
        $anggota = Penduduk::factory()->create([
            'id_kk' => $kkAsal->id_kk,
            'role_kk' => RoleKk::Anggota,
        ]);
        $kepalaSebelumnya = Penduduk::factory()->kepalaKeluarga()->create(['id_kk' => $kkTujuan->id_kk]);
        $anggotaBaru = Penduduk::factory()->create([
            'id_kk' => $kkTujuan->id_kk,
            'role_kk' => RoleKk::Anggota,
        ]);
        $ketua = User::factory()->ketuaRt()->create();

        $this->withSession(['wajib_ganti_kata_sandi' => false])
            ->actingAs($ketua)
            ->post(route('ketua-rt.kk.anggota.pindahkan', [$kkAsal->id_kk, $anggota->id_penduduk]), [
                'id_kk_tujuan' => $kkTujuan->id_kk,
            ])
            ->assertRedirect();

        $this->withSession(['wajib_ganti_kata_sandi' => false])
            ->actingAs($ketua)
            ->post(route('ketua-rt.kk.anggota.kepala', [$kkTujuan->id_kk, $anggotaBaru->id_penduduk]))
            ->assertRedirect();

        $transfer = LogAktivitas::query()->where('aksi', 'kk.anggota_dipindahkan')->firstOrFail();
        $perubahanKepala = LogAktivitas::query()->where('aksi', 'kk.kepala_diubah')->firstOrFail();

        $this->assertSame($kkAsal->id_kk, $transfer->nilai_lama['id_kk']);
        $this->assertSame($kkTujuan->id_kk, $transfer->nilai_baru['id_kk']);
        $this->assertSame($kepalaSebelumnya->id_penduduk, $perubahanKepala->nilai_lama['id_penduduk']);
        $this->assertSame($anggotaBaru->id_penduduk, $perubahanKepala->nilai_baru['id_penduduk']);
    }

    public function test_failed_export_reauthentication_is_recorded_without_exporting(): void
    {
        $ketua = User::factory()->ketuaRt()->create();

        $this->actingAs($ketua)
            ->post(route('ketua-rt.audit.export'), ['kata_sandi_saat_ini' => 'salah'])
            ->assertSessionHasErrors('kata_sandi_saat_ini');

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'reauth_gagal',
            'id_user' => $ketua->id_user,
        ]);
        $this->assertDatabaseMissing('log_aktivitas', ['aksi' => 'audit.diekspor']);
    }
}

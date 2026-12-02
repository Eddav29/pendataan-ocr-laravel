<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\JenisDokumen;
use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Exceptions\SistemSibukException;
use App\Models\DataUsulan;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Services\Nik\DokumenIdentitasGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class DokumenIdentitasGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_mysql_document_lock_rejects_a_busy_key_and_releases_afterwards(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            self::markTestSkipped('Pengujian advisory lock memerlukan MySQL.');
        }

        config(['pendataan.nik_lock_timeout' => 1]);
        config(['database.connections.mysql_kedua' => config('database.connections.mysql')]);
        $connection = DB::connection('mysql_kedua');
        $key = DokumenIdentitasGuard::namaKunci(JenisDokumen::SIM, 'SIM123456');
        $connection->selectOne('SELECT GET_LOCK(?, 0) AS ok', [$key]);

        try {
            $this->expectException(SistemSibukException::class);
            app(DokumenIdentitasGuard::class)->dengan(
                JenisDokumen::SIM,
                'SIM-123 456',
                static fn (): null => null,
            );
        } finally {
            $connection->selectOne('SELECT RELEASE_LOCK(?)', [$key]);
            DB::purge('mysql_kedua');
        }
    }

    public function test_pending_revision_and_approved_submissions_block_document_reuse(): void
    {
        foreach ([StatusPengajuan::Pending, StatusPengajuan::Revisi, StatusPengajuan::Disetujui] as $status) {
            $pengajuan = PengajuanPendataan::create([
                'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
                'status' => $status,
                'tanggal_pengajuan' => now(),
                'id_user' => User::factory()->create()->id_user,
            ]);
            DataUsulan::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'nomor_sim' => 'SIM-'.$status->value,
            ]);

            try {
                app(DokumenIdentitasGuard::class)->pastikanBelumAda(JenisDokumen::SIM, 'sim '.$status->value);
                self::fail('Dokumen aktif seharusnya ditolak.');
            } catch (AturanBisnisException $exception) {
                self::assertSame('dokumen_dalam_pengajuan', $exception->kode);
            }
        }
    }

    public function test_mysql_document_lock_releases_when_callback_fails(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            self::markTestSkipped('Pengujian advisory lock memerlukan MySQL.');
        }

        $key = DokumenIdentitasGuard::namaKunci(JenisDokumen::KTM, 'NIM123');

        try {
            app(DokumenIdentitasGuard::class)->dengan(
                JenisDokumen::KTM,
                'nim-123',
                static function (): never {
                    throw new RuntimeException('synthetic document failure');
                },
            );
            self::fail('Exception callback tidak diteruskan.');
        } catch (RuntimeException $exception) {
            self::assertSame('synthetic document failure', $exception->getMessage());
        }

        $lock = DB::connection()->selectOne('SELECT IS_USED_LOCK(?) AS owner', [$key]);
        self::assertNull($lock->owner);
    }
}

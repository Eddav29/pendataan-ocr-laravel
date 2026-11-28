<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Exceptions\SistemSibukException;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Services\Nik\NikGuard;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class NikGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_a_stable_mysql_lock_name_within_the_limit(): void
    {
        $name = NikGuard::namaKunci('1234567890123456');

        $this->assertSame(46, strlen($name));
        $this->assertSame($name, NikGuard::namaKunci('1234567890123456'));
    }

    public function test_it_returns_the_callback_result_and_releases_the_lock(): void
    {
        $guard = app(NikGuard::class);
        $result = $guard->dengan('1234 5678 9012 3456', static fn (string $nik): string => $nik);
        $lockName = NikGuard::namaKunci('1234567890123456');
        $lock = DB::connection()->selectOne('SELECT IS_USED_LOCK(?) AS owner', [$lockName]);

        $this->assertSame('1234567890123456', $result);
        $this->assertNull($lock->owner);
    }

    public function test_it_releases_the_lock_when_the_callback_throws(): void
    {
        $guard = app(NikGuard::class);
        $lockName = NikGuard::namaKunci('1234567890123456');

        try {
            $guard->dengan('1234567890123456', static function (): never {
                throw new RuntimeException('callback failed');
            });
            $this->fail('The callback exception was not rethrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('callback failed', $exception->getMessage());
        }

        $lock = DB::connection()->selectOne('SELECT IS_USED_LOCK(?) AS owner', [$lockName]);
        $this->assertNull($lock->owner);
    }

    public function test_it_rejects_a_nik_when_another_connection_holds_its_lock(): void
    {
        $nik = '1234567890123456';
        $lockName = NikGuard::namaKunci($nik);
        config([
            'database.connections.mysql_kedua' => config('database.connections.mysql'),
            'pendataan.nik_lock_timeout' => 1,
        ]);
        $connection = DB::connection('mysql_kedua');
        $lock = $connection->selectOne('SELECT GET_LOCK(?, 0) AS ok', [$lockName]);

        $this->assertSame(1, (int) $lock->ok);

        try {
            $this->expectException(SistemSibukException::class);
            app(NikGuard::class)->dengan($nik, static fn (): null => null);
        } finally {
            $connection->selectOne('SELECT RELEASE_LOCK(?)', [$lockName]);
            DB::purge('mysql_kedua');
        }
    }

    public function test_it_rejects_a_nik_that_is_not_sixteen_digits(): void
    {
        try {
            app(NikGuard::class)->dengan('invalid', static fn (): null => null);
            $this->fail('An invalid NIK was accepted.');
        } catch (AturanBisnisException $exception) {
            $this->assertSame('nik_tidak_valid', $exception->kode);
        }
    }

    public function test_it_rejects_nik_values_on_existing_or_soft_deleted_residents(): void
    {
        foreach ([false, true] as $softDeleted) {
            $resident = Penduduk::factory()->create([
                'nik' => $softDeleted ? '2222222222222222' : '1111111111111111',
            ]);

            if ($softDeleted) {
                $resident->delete();
            }

            $this->assertBusinessRule(
                'nik_sudah_terdaftar',
                fn () => app(NikGuard::class)->pastikanBelumAda($resident->nik),
            );
        }
    }

    public function test_it_rejects_open_initial_and_add_member_proposals(): void
    {
        $sequence = 1;

        foreach ([StatusPengajuan::Pending, StatusPengajuan::Revisi] as $status) {
            foreach ([JenisPengajuan::PendataanAwal, JenisPengajuan::TambahAnggota] as $jenis) {
                $nik = (string) (6000000000000000 + $sequence);
                $sequence++;
                $this->createProposal($nik, $status, $jenis);

                $this->assertBusinessRule(
                    'nik_dalam_pengajuan',
                    fn () => app(NikGuard::class)->pastikanBelumAda($nik),
                );
            }
        }
    }

    public function test_it_ignores_closed_or_unrelated_proposals(): void
    {
        $sequence = 1;

        foreach ([
            [StatusPengajuan::Disetujui, JenisPengajuan::PendataanAwal],
            [StatusPengajuan::Ditolak, JenisPengajuan::TambahAnggota],
            [StatusPengajuan::Pending, JenisPengajuan::UbahAnggota],
        ] as [$status, $jenis]) {
            $nik = (string) (7000000000000000 + $sequence);
            $sequence++;
            $this->createProposal($nik, $status, $jenis);

            app(NikGuard::class)->pastikanBelumAda($nik);
            $this->addToAssertionCount(1);
        }
    }

    public function test_it_honors_excluded_resident_and_proposal_ids(): void
    {
        $nik = '3333333333333333';
        $resident = Penduduk::factory()->create(['nik' => $nik]);
        app(NikGuard::class)->pastikanBelumAda($nik, null, $resident->id_penduduk);

        $proposalId = $this->createProposal(
            '4444444444444444',
            StatusPengajuan::Pending,
            JenisPengajuan::PendataanAwal,
        );
        app(NikGuard::class)->pastikanBelumAda('4444444444444444', $proposalId);

        $this->addToAssertionCount(1);
    }

    public function test_it_maps_only_mysql_duplicate_key_errors(): void
    {
        Penduduk::factory()->create(['nik' => '5555555555555555']);

        try {
            Penduduk::factory()->create(['nik' => '5555555555555555']);
            $this->fail('The duplicate NIK was accepted.');
        } catch (QueryException $exception) {
            $mapped = NikGuard::petakanPelanggaranUnique($exception);
            $this->assertInstanceOf(AturanBisnisException::class, $mapped);
            $this->assertSame('nik_sudah_terdaftar', $mapped->kode);
            $this->assertStringNotContainsString('5555555555555555', $mapped->getMessage());
        }

        try {
            DB::select('SELECT * FROM table_that_does_not_exist');
            $this->fail('The invalid table query unexpectedly succeeded.');
        } catch (QueryException $exception) {
            $this->assertNull(NikGuard::petakanPelanggaranUnique($exception));
        }
    }

    private function createProposal(
        string $nik,
        StatusPengajuan $status,
        JenisPengajuan $jenis,
    ): int {
        $user = User::factory()->create();
        $proposal = PengajuanPendataan::create([
            'jenis_pengajuan' => $jenis,
            'status' => $status,
            'tanggal_pengajuan' => now(),
            'id_user' => $user->id_user,
        ]);
        DB::table('data_usulan')->insert([
            'id_pengajuan' => $proposal->id_pengajuan,
            'nik' => $nik,
        ]);

        return $proposal->id_pengajuan;
    }

    private function assertBusinessRule(string $code, Closure $callback): void
    {
        try {
            $callback();
            $this->fail('The business rule was not enforced.');
        } catch (AturanBisnisException $exception) {
            $this->assertSame($code, $exception->kode);
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\KategoriLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use ReflectionClass;
use RuntimeException;
use Tests\TestCase;

class AuditLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_writes_audit_values_and_masks_nik_recursively(): void
    {
        $log = app(AuditLogger::class)->catat(
            KategoriLog::Keamanan,
            'keamanan.nik_reveal',
            'Penduduk',
            12,
            ['nik' => '1234567890123456'],
            [
                'identitas' => '3507123456789012',
                'data' => ['nik_baru' => '3507 1234 5678 9012'],
            ],
        );

        $this->assertSame(KategoriLog::Keamanan, $log->kategori);
        $this->assertSame('keamanan.nik_reveal', $log->aksi);
        $this->assertSame('Penduduk', $log->target_tipe);
        $this->assertSame(12, $log->target_id);
        $this->assertSame(['nik' => '1234************'], $log->nilai_lama);
        $this->assertSame([
            'identitas' => '3507************',
            'data' => ['nik_baru' => '3507************'],
        ], $log->nilai_baru);
    }

    public function test_it_removes_password_and_token_values_at_every_level(): void
    {
        $log = app(AuditLogger::class)->catat(
            KategoriLog::Sistem,
            'sistem.pengujian',
            nilaiBaru: [
                'password_hash' => 'hidden',
                'data' => [
                    'kata_sandi' => 'hidden',
                    'access_token' => 'hidden',
                    'aman' => 'tetap',
                ],
            ],
        );

        $this->assertSame(['data' => ['aman' => 'tetap']], $log->nilai_baru);
    }

    public function test_it_uses_the_authenticated_actor_or_the_system_snapshot(): void
    {
        $user = User::factory()->create(['nama' => 'Aktor Uji']);
        Auth::login($user);

        $userLog = app(AuditLogger::class)->catat(KategoriLog::Administratif, 'administratif.uji');

        $this->assertSame($user->id_user, $userLog->id_user);
        $this->assertSame('Aktor Uji', $userLog->nama_aktor);

        Auth::logout();
        $systemLog = app(AuditLogger::class)->catat(KategoriLog::Sistem, 'sistem.uji');

        $this->assertNull($systemLog->id_user);
        $this->assertSame('SISTEM', $systemLog->nama_aktor);
        $this->assertNull($systemLog->ip_address);
    }

    public function test_it_participates_in_the_callers_transaction(): void
    {
        try {
            DB::transaction(function (): void {
                app(AuditLogger::class)->catat(KategoriLog::Sistem, 'sistem.rollback');
                throw new RuntimeException('rollback');
            });
        } catch (RuntimeException) {
            $this->addToAssertionCount(1);
        }

        $this->assertDatabaseMissing('log_aktivitas', ['aksi' => 'sistem.rollback']);
    }

    public function test_it_exposes_no_public_mutation_or_deletion_methods(): void
    {
        $methods = array_values(array_map(
            static fn ($method): string => $method->getName(),
            array_filter(
                (new ReflectionClass(AuditLogger::class))->getMethods(\ReflectionMethod::IS_PUBLIC),
                static fn ($method): bool => ! $method->isConstructor(),
            ),
        ));

        $this->assertSame(['catat'], $methods);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Middleware;

use App\Http\Middleware\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class PeranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'peran:KetuaRT'])
            ->get('/_uji/peran-ketua', static fn (): string => 'ok')
            ->name('uji.peran.ketua');
        Route::middleware(['web', 'peran:Warga,KetuaRT'])
            ->get('/_uji/peran-ganda', static fn (): string => 'ok');
    }

    public function test_it_allows_the_required_role_and_logs_denied_roles_without_personal_data(): void
    {
        $ketua = User::factory()->ketuaRt()->create();
        $this->actingAs($ketua)->get('/_uji/peran-ketua')->assertOk();

        $warga = User::factory()->create([
            'nama' => 'Nama Rahasia',
            'email' => 'rahasia@example.test',
        ]);
        Log::spy();
        $logger = \Mockery::mock(LoggerInterface::class);
        Log::shouldReceive('channel')->once()->with('keamanan')->andReturn($logger);
        $logger->shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($warga): bool {
                $this->assertSame('Akses ditolak karena peran tidak sesuai.', $message);
                $this->assertSame([
                    'id_user' => $warga->id_user,
                    'nama_rute' => 'uji.peran.ketua',
                    'peran' => 'Warga',
                ], $context);

                return true;
            });

        $this->actingAs($warga)->get('/_uji/peran-ketua')->assertForbidden();
    }

    public function test_it_allows_each_role_in_a_multi_role_route(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/_uji/peran-ganda')
            ->assertOk();

        $this->actingAs(User::factory()->ketuaRt()->create())
            ->get('/_uji/peran-ganda')
            ->assertOk();
    }

    public function test_secretary_inherits_warga_routes_and_successful_reads_are_audited(): void
    {
        $sekretaris = User::factory()->sekretaris()->create();

        $this->actingAs($sekretaris)
            ->get('/_uji/peran-ganda')
            ->assertOk();

        $this->assertDatabaseHas('log_aktivitas', [
            'id_user' => $sekretaris->id_user,
            'aksi' => 'sekretaris.akses_baca',
        ]);
    }

    public function test_it_leaves_guest_authentication_to_the_authentication_handler(): void
    {
        $this->getJson('/_uji/peran-ketua')->assertUnauthorized();
    }

    public function test_it_throws_for_an_unknown_role_configuration(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(Peran::class)->handle(
            Request::create('/_uji/peran-ketua'),
            static fn (): Response => response('ok'),
            'TidakAda',
        );
    }
}

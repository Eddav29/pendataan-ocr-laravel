<?php

declare(strict_types=1);

namespace Tests\Feature\Middleware;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AkunAktifTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'akun.aktif'])
            ->get('/_uji/akun-aktif', static fn (): string => 'ok');
    }

    public function test_it_allows_an_active_warga_with_a_resident_record(): void
    {
        $resident = Penduduk::factory()->create();
        $user = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => $resident->id_penduduk,
        ]);

        $this->actingAs($user)->get('/_uji/akun-aktif')->assertOk();
    }

    public function test_it_logs_out_accounts_that_are_not_active(): void
    {
        foreach ([
            StatusAkun::Nonaktif,
            StatusAkun::MenungguVerifikasiEmail,
            StatusAkun::MenungguPersetujuan,
        ] as $status) {
            $user = User::factory()->create(['status_aktif' => $status]);

            $this->actingAs($user)
                ->get('/_uji/akun-aktif')
                ->assertRedirect(route('login'))
                ->assertSessionHas('error', __('pendataan.akun_tidak_aktif', [], 'id'));
            $this->assertGuest();
        }
    }

    public function test_it_rejects_an_active_warga_without_a_resident_record(): void
    {
        $user = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => null,
        ]);

        $this->actingAs($user)
            ->get('/_uji/akun-aktif')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('pendataan.akun_tidak_aktif', [], 'id'));
        $this->assertGuest();
    }

    public function test_it_allows_an_active_chair_without_a_resident_record(): void
    {
        $user = User::factory()->ketuaRt()->create([
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => null,
        ]);

        $this->actingAs($user)->get('/_uji/akun-aktif')->assertOk();
    }

    public function test_it_redirects_inactive_accounts_when_a_login_route_exists(): void
    {
        Route::get('/_uji/login', static fn (): string => 'login')->name('login');
        $user = User::factory()->create(['status_aktif' => StatusAkun::Nonaktif]);

        $this->actingAs($user)
            ->get('/_uji/akun-aktif')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('pendataan.akun_tidak_aktif', [], 'id'));
        $this->assertGuest();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_warga_can_sign_in_and_is_redirected_to_their_dashboard(): void
    {
        $penduduk = Penduduk::factory()->create();
        $user = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => $penduduk->id_penduduk,
        ]);
        $sessionIdSebelumMasuk = session()->getId();

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('warga.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionIdSebelumMasuk, session()->getId());
    }

    public function test_active_ketua_rt_can_sign_in_and_is_redirected_to_their_dashboard(): void
    {
        $user = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('ketua-rt.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_and_unknown_email_receive_the_same_generic_error(): void
    {
        $user = User::factory()->ketuaRt()->create();
        $pesanUmum = __('pendataan.auth.login_gagal', [], 'id');

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors(['email' => $pesanUmum]);
        $this->assertGuest();

        $this->post(route('login.proses'), [
            'email' => 'tidak-ada@example.test',
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors(['email' => $pesanUmum]);
        $this->assertGuest();
    }

    public function test_correct_password_discloses_only_the_account_status_message(): void
    {
        $kasus = [
            [
                StatusAkun::MenungguVerifikasiEmail,
                __('pendataan.auth.email_belum_diverifikasi', [], 'id'),
            ],
            [
                StatusAkun::MenungguPersetujuan,
                __('pendataan.auth.menunggu_persetujuan', [], 'id'),
            ],
            [
                StatusAkun::Nonaktif,
                __('pendataan.auth.akun_tidak_aktif', [], 'id'),
            ],
        ];

        foreach ($kasus as [$status, $pesan]) {
            $user = User::factory()->create(['status_aktif' => $status]);

            $this->post(route('login.proses'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertSessionHasErrors(['email' => $pesan]);

            $this->assertGuest();
        }
    }

    public function test_warga_without_a_resident_record_is_not_allowed_to_sign_in(): void
    {
        $user = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => null,
        ]);

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => __('pendataan.auth.akun_tidak_aktif', [], 'id'),
        ]);

        $this->assertGuest();
    }

    public function test_inactive_account_with_wrong_password_gets_the_generic_error(): void
    {
        $user = User::factory()->menungguVerifikasi()->create();

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors([
            'email' => __('pendataan.auth.login_gagal', [], 'id'),
        ]);
    }

    public function test_email_is_trimmed_and_lowercased_before_authentication(): void
    {
        $user = User::factory()->ketuaRt()->create([
            'email' => 'ketua.login@example.test',
            'status_aktif' => StatusAkun::Aktif,
        ]);

        $this->post(route('login.proses'), [
            'email' => '  KETUA.LOGIN@EXAMPLE.TEST  ',
            'password' => 'password',
        ])->assertRedirect(route('ketua-rt.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_users_opening_login_are_redirected_by_role(): void
    {
        $penduduk = Penduduk::factory()->create();
        $user = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => $penduduk->id_penduduk,
        ]);

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('warga.dashboard'));
    }

    public function test_guests_are_redirected_to_login_and_other_roles_are_forbidden(): void
    {
        $this->get(route('warga.dashboard'))->assertRedirect(route('login'));

        $user = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => Penduduk::factory()->create()->id_penduduk,
        ]);

        $this->actingAs($user)
            ->get(route('ketua-rt.dashboard'))
            ->assertForbidden();
    }

    public function test_account_deactivated_during_a_session_is_logged_out_on_the_next_request(): void
    {
        $user = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
        $this->actingAs($user);

        $user->status_aktif = StatusAkun::Nonaktif;
        $user->save();

        $this->get(route('ketua-rt.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('pendataan.akun_tidak_aktif', [], 'id'));
        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session_and_get_logout_is_not_registered(): void
    {
        $user = User::factory()->ketuaRt()->create();
        $this->actingAs($user);

        $this->get('/keluar')->assertMethodNotAllowed();

        $this->post(route('logout'))
            ->assertRedirect(route('beranda'))
            ->assertSessionHas('status', __('pendataan.auth.logout_berhasil', [], 'id'));

        $this->assertGuest();
    }

    public function test_guest_posting_to_logout_is_redirected_to_login(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }
}

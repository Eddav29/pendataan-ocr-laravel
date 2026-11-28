<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\KategoriLog;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\LogAktivitas;
use App\Models\Penduduk;
use App\Models\User;
use Database\Seeders\KetuaRtSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KataSandiAwalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pendataan.admin_email' => 'ketua.fase4@example.test',
            'pendataan.admin_password_awal' => 'awal-uji-123',
        ]);
    }

    public function test_seeded_ketua_rt_must_change_the_initial_password_but_can_log_out(): void
    {
        app(KetuaRtSeeder::class)->run();
        $user = User::query()->where('email', 'ketua.fase4@example.test')->firstOrFail();

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'awal-uji-123',
        ])->assertRedirect(route('akun.kata-sandi'))
            ->assertSessionHas('wajib_ganti_kata_sandi', true);

        $this->get(route('ketua-rt.dashboard'))
            ->assertRedirect(route('akun.kata-sandi'))
            ->assertSessionHas('galat', __('pendataan.auth.wajib_ganti_kata_sandi', [], 'id'));

        $this->get(route('pendataan.create'))
            ->assertRedirect(route('akun.kata-sandi'));

        $this->post(route('logout'))->assertRedirect(route('beranda'));
        $this->assertGuest();
    }

    public function test_changing_the_initial_password_clears_the_flag_and_records_audit(): void
    {
        $user = User::factory()->ketuaRt()->create([
            'status_aktif' => StatusAkun::Aktif,
            'password_hash' => 'awal-uji-123',
        ]);

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'awal-uji-123',
        ])->assertRedirect(route('akun.kata-sandi'));
        $sessionIdSebelumGanti = session()->getId();

        $this->put(route('akun.kata-sandi.perbarui'), [
            'kata_sandi_saat_ini' => 'awal-uji-123',
            'password' => 'kata-sandi-baru-123',
            'password_confirmation' => 'kata-sandi-baru-123',
        ])->assertRedirect(route('ketua-rt.dashboard'))
            ->assertSessionMissing('wajib_ganti_kata_sandi');

        $user->refresh();
        $this->assertTrue(Hash::check('kata-sandi-baru-123', $user->getAuthPassword()));
        $this->assertNotSame($sessionIdSebelumGanti, session()->getId());
        $this->assertDatabaseHas('log_aktivitas', [
            'kategori' => KategoriLog::Keamanan->value,
            'aksi' => 'kata_sandi_diubah',
            'target_tipe' => User::class,
            'target_id' => $user->id_user,
        ]);
    }

    public function test_initial_password_and_current_password_cannot_be_reused(): void
    {
        $user = User::factory()->ketuaRt()->create([
            'status_aktif' => StatusAkun::Aktif,
            'password_hash' => 'kata-sandi-lama-123',
        ]);
        $this->actingAs($user)->withSession(['wajib_ganti_kata_sandi' => true]);

        $this->put(route('akun.kata-sandi.perbarui'), [
            'kata_sandi_saat_ini' => 'kata-sandi-lama-123',
            'password' => 'awal-uji-123',
            'password_confirmation' => 'awal-uji-123',
        ])->assertSessionHasErrors([
            'password' => __('pendataan.auth.kata_sandi_baru_tidak_boleh_sama_dengan_awal', [], 'id'),
        ]);

        $this->put(route('akun.kata-sandi.perbarui'), [
            'kata_sandi_saat_ini' => 'kata-sandi-lama-123',
            'password' => 'kata-sandi-lama-123',
            'password_confirmation' => 'kata-sandi-lama-123',
        ])->assertSessionHasErrors('password');
    }

    public function test_wrong_current_password_is_audited_without_flashing_passwords_or_clearing_flag(): void
    {
        $user = User::factory()->ketuaRt()->create([
            'status_aktif' => StatusAkun::Aktif,
            'password_hash' => 'kata-sandi-benar-123',
        ]);
        $this->actingAs($user)->withSession(['wajib_ganti_kata_sandi' => true]);

        $this->put(route('akun.kata-sandi.perbarui'), [
            'kata_sandi_saat_ini' => 'kata-sandi-rahasia-salah',
            'password' => 'kata-sandi-baru-123',
            'password_confirmation' => 'kata-sandi-baru-123',
        ])->assertSessionHasErrors([
            'kata_sandi_saat_ini' => __('pendataan.auth.kata_sandi_saat_ini_salah', [], 'id'),
        ])->assertSessionHas('wajib_ganti_kata_sandi', true);

        $audit = LogAktivitas::query()
            ->where('aksi', 'reauth_gagal')
            ->where('target_id', $user->id_user)
            ->firstOrFail();
        $this->assertSame(KategoriLog::Keamanan, $audit->kategori);
        $this->assertStringNotContainsString(
            'kata-sandi-rahasia-salah',
            json_encode([$audit->nilai_lama, $audit->nilai_baru], JSON_THROW_ON_ERROR),
        );
        $this->assertFalse(array_key_exists('kata_sandi_saat_ini', session()->all()));
    }

    public function test_sixth_failed_reauthentication_attempt_returns_429(): void
    {
        $user = User::factory()->ketuaRt()->create([
            'status_aktif' => StatusAkun::Aktif,
            'password_hash' => 'kata-sandi-benar-123',
        ]);
        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->put(route('akun.kata-sandi.perbarui'), [
                'kata_sandi_saat_ini' => 'kata-sandi-rahasia-salah',
                'password' => 'kata-sandi-baru-123',
                'password_confirmation' => 'kata-sandi-baru-123',
            ])->assertRedirect();
        }

        $this->put(route('akun.kata-sandi.perbarui'), [
            'kata_sandi_saat_ini' => 'kata-sandi-rahasia-salah',
            'password' => 'kata-sandi-baru-123',
            'password_confirmation' => 'kata-sandi-baru-123',
        ])->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_only_ketua_rt_using_the_configured_initial_password_gets_the_flag(): void
    {
        $ketuaDenganKataSandiLain = User::factory()->ketuaRt()->create([
            'status_aktif' => StatusAkun::Aktif,
            'password_hash' => 'kata-sandi-sudah-diganti',
        ]);

        $this->post(route('login.proses'), [
            'email' => $ketuaDenganKataSandiLain->email,
            'password' => 'kata-sandi-sudah-diganti',
        ])->assertRedirect(route('ketua-rt.dashboard'))
            ->assertSessionMissing('wajib_ganti_kata_sandi');

        $this->post(route('logout'));

        $penduduk = Penduduk::factory()->create();
        $warga = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => $penduduk->id_penduduk,
            'password_hash' => 'awal-uji-123',
        ]);

        $this->post(route('login.proses'), [
            'email' => $warga->email,
            'password' => 'awal-uji-123',
        ])->assertRedirect(route('warga.dashboard'))
            ->assertSessionMissing('wajib_ganti_kata_sandi');
    }

    public function test_empty_initial_password_does_not_set_a_mandatory_change_flag(): void
    {
        config(['pendataan.admin_password_awal' => '']);
        $user = User::factory()->ketuaRt()->create([
            'status_aktif' => StatusAkun::Aktif,
            'password_hash' => 'kata-sandi-lama-123',
        ]);

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'kata-sandi-lama-123',
        ])->assertRedirect(route('ketua-rt.dashboard'))
            ->assertSessionMissing('wajib_ganti_kata_sandi');
    }
}

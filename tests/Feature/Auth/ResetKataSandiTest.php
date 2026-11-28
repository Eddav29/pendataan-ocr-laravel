<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\KategoriLog;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\LogAktivitas;
use App\Models\Penduduk;
use App\Models\User;
use App\Notifications\ResetKataSandiNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ResetKataSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_request_has_the_same_response_and_notifies_only_active_users(): void
    {
        Notification::fake();
        $active = User::factory()->ketuaRt()->create([
            'email' => 'aktif-reset@example.test',
            'status_aktif' => StatusAkun::Aktif,
        ]);
        $inactiveUsers = [
            User::factory()->create([
                'email' => 'nonaktif-reset@example.test',
                'status_aktif' => StatusAkun::Nonaktif,
            ]),
            User::factory()->create([
                'email' => 'verifikasi-reset@example.test',
                'status_aktif' => StatusAkun::MenungguVerifikasiEmail,
            ]),
            User::factory()->create([
                'email' => 'persetujuan-reset@example.test',
                'status_aktif' => StatusAkun::MenungguPersetujuan,
            ]),
        ];
        $pesanUmum = __('pendataan.auth.reset_kata_sandi_dikirim', [], 'id');

        $this->post(route('password.email'), ['email' => $active->email])
            ->assertRedirect()
            ->assertSessionHas('status', $pesanUmum);
        $this->post(route('password.email'), ['email' => 'tidak-ada-reset@example.test'])
            ->assertRedirect()
            ->assertSessionHas('status', $pesanUmum);

        foreach ($inactiveUsers as $user) {
            $this->post(route('password.email'), ['email' => $user->email])
                ->assertRedirect()
                ->assertSessionHas('status', $pesanUmum);
            Notification::assertNotSentTo($user, ResetKataSandiNotification::class);
        }

        Notification::assertSentTo($active, ResetKataSandiNotification::class);
        $notification = Notification::sent($active, ResetKataSandiNotification::class)->first();
        $this->assertInstanceOf(ShouldQueue::class, $notification);
    }

    public function test_valid_token_updates_password_emits_event_and_records_audit_without_password_data(): void
    {
        Notification::fake();
        Event::fake([PasswordReset::class]);
        $user = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', __('pendataan.auth.reset_kata_sandi_berhasil', [], 'id'));

        $user->refresh();
        $this->assertTrue(Hash::check('rahasia-baru-123', $user->getAuthPassword()));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        Event::assertDispatched(PasswordReset::class);
        $audit = LogAktivitas::query()
            ->where('aksi', 'kata_sandi_direset')
            ->where('target_id', $user->id_user)
            ->firstOrFail();
        $this->assertSame(KategoriLog::Keamanan, $audit->kategori);
        $this->assertSame(User::class, $audit->target_tipe);
        $this->assertStringNotContainsString(
            'rahasia-baru-123',
            json_encode([$audit->nilai_lama, $audit->nilai_baru], JSON_THROW_ON_ERROR),
        );
    }

    public function test_expired_or_reused_reset_tokens_show_the_same_generic_error(): void
    {
        $user = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
        $expiredToken = Password::broker()->createToken($user);

        $this->travel(61)->minutes();

        $this->post(route('password.update'), [
            'token' => $expiredToken,
            'email' => $user->email,
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertSessionHasErrors([
            'email' => __('pendataan.auth.reset_kata_sandi_gagal', [], 'id'),
        ]);

        $this->travelBack();
        $validToken = Password::broker()->createToken($user);
        $kredensial = [
            'token' => $validToken,
            'email' => $user->email,
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ];

        $this->post(route('password.update'), $kredensial)
            ->assertRedirect(route('login'));
        $this->post(route('password.update'), $kredensial)
            ->assertSessionHasErrors([
                'email' => __('pendataan.auth.reset_kata_sandi_gagal', [], 'id'),
            ]);
    }

    public function test_reset_is_rejected_if_the_account_becomes_inactive(): void
    {
        $user = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
        $token = Password::broker()->createToken($user);
        $user->status_aktif = StatusAkun::Nonaktif;
        $user->save();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertSessionHasErrors([
            'email' => __('pendataan.auth.reset_kata_sandi_gagal', [], 'id'),
        ]);
    }

    public function test_password_reset_rejects_short_or_unconfirmed_passwords(): void
    {
        $user = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'berbeda-123',
        ])->assertSessionHasErrors('password');
    }

    public function test_reset_email_contains_neither_full_name_nor_nik(): void
    {
        $penduduk = Penduduk::factory()->create([
            'nik' => '1234567890123456',
            'nama_lengkap' => 'Nama Rahasia Uji',
        ]);
        $user = User::factory()->create([
            'nama' => 'Nama Rahasia Uji',
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => $penduduk->id_penduduk,
        ]);
        $email = (new ResetKataSandiNotification('token-uji'))->toMail($user)->render()->toHtml();

        $this->assertStringNotContainsString('Nama Rahasia Uji', $email);
        $this->assertStringNotContainsString('1234567890123456', $email);
    }
}

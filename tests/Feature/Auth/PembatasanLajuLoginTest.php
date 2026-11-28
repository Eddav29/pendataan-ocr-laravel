<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class PembatasanLajuLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_sixth_failed_attempt_returns_429_and_logs_no_email(): void
    {
        $email = 'percobaan@example.test';
        $logger = \Mockery::mock();
        $logger->shouldReceive('warning')
            ->once()
            ->withArgs(static function (string $message, array $context) use ($email): bool {
                return $context['peristiwa'] === 'masuk_dibatasi'
                    && $context['ip'] === '127.0.0.1'
                    && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), $email);
            });
        Log::spy();
        Log::shouldReceive('channel')->with('keamanan')->andReturn($logger);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.proses'), [
                'email' => $email,
                'password' => 'kata-sandi-salah',
            ])->assertRedirect();
        }

        $this->post(route('login.proses'), [
            'email' => $email,
            'password' => 'kata-sandi-salah',
        ])->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_a_different_email_from_the_same_ip_has_a_separate_failure_counter(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.proses'), [
                'email' => 'akun-pertama@example.test',
                'password' => 'kata-sandi-salah',
            ])->assertRedirect();
        }

        $this->post(route('login.proses'), [
            'email' => 'akun-kedua@example.test',
            'password' => 'kata-sandi-salah',
        ])->assertRedirect();
    }

    public function test_successful_login_clears_the_pair_failure_counter(): void
    {
        $user = User::factory()->ketuaRt()->create([
            'email' => 'ketua-limiter@example.test',
            'status_aktif' => StatusAkun::Aktif,
        ]);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post(route('login.proses'), [
                'email' => $user->email,
                'password' => 'kata-sandi-salah',
            ])->assertRedirect();
        }

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('ketua-rt.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('beranda'));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.proses'), [
                'email' => $user->email,
                'password' => 'kata-sandi-salah',
            ])->assertRedirect();
        }

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'kata-sandi-salah',
        ])->assertTooManyRequests();
    }

    public function test_failure_counter_expires_after_one_minute(): void
    {
        $email = 'kedaluwarsa@example.test';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.proses'), [
                'email' => $email,
                'password' => 'kata-sandi-salah',
            ])->assertRedirect();
        }

        $this->travel(61)->seconds();

        $this->post(route('login.proses'), [
            'email' => $email,
            'password' => 'kata-sandi-salah',
        ])->assertRedirect();
    }

    public function test_login_ip_limiter_returns_429_on_the_thirty_first_request(): void
    {
        $email = 'ip-limiter@example.test';
        $kunciPercobaanGagal = Str::transliterate(Str::lower($email).'|127.0.0.1');

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            RateLimiter::clear($kunciPercobaanGagal);
            $response = $this->post(route('login.proses'), [
                'email' => $email,
                'password' => 'kata-sandi-salah',
            ]);

            $response->assertRedirect();
        }

        RateLimiter::clear($kunciPercobaanGagal);
        $this->post(route('login.proses'), [
            'email' => $email,
            'password' => 'kata-sandi-salah',
        ])->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_fourth_password_reset_request_per_hour_returns_429(): void
    {
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->post(route('password.email'), [
                'email' => 'unknown-reset@example.test',
            ])->assertRedirect();
        }

        $this->post(route('password.email'), [
            'email' => 'unknown-reset@example.test',
        ])->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }
}

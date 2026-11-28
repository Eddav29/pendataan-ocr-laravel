<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AutentikasiService
{
    public function masuk(string $email, string $kataSandi, string $ip): User
    {
        $kunci = Str::transliterate(Str::lower($email).'|'.$ip);

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $waktuTunggu = max(1, RateLimiter::availableIn($kunci));

            Log::channel('keamanan')->warning('Login dibatasi karena terlalu banyak percobaan.', [
                'peristiwa' => 'masuk_dibatasi',
                'ip' => $ip,
            ]);

            throw new ThrottleRequestsException(
                headers: ['Retry-After' => (string) $waktuTunggu],
            );
        }

        $kredensialAktif = [
            'email' => $email,
            'password' => $kataSandi,
            'status_aktif' => StatusAkun::Aktif->value,
        ];

        if (Auth::attempt($kredensialAktif)) {
            $user = Auth::user();

            if (
                $user instanceof User
                && ($user->role_user !== RoleUser::Warga || $user->id_penduduk !== null)
            ) {
                RateLimiter::clear($kunci);

                return $user;
            }

            Auth::logout();
        }

        RateLimiter::hit($kunci, 60);

        if (Auth::validate(['email' => $email, 'password' => $kataSandi])) {
            $user = User::query()->where('email', $email)->first();

            if ($user instanceof User) {
                $pesan = match ($user->status_aktif) {
                    StatusAkun::MenungguVerifikasiEmail => __('pendataan.auth.email_belum_diverifikasi', [], 'id'),
                    StatusAkun::MenungguPersetujuan => __('pendataan.auth.menunggu_persetujuan', [], 'id'),
                    StatusAkun::Nonaktif => __('pendataan.auth.akun_tidak_aktif', [], 'id'),
                    StatusAkun::Aktif => $user->role_user === RoleUser::Warga && $user->id_penduduk === null
                        ? __('pendataan.auth.akun_tidak_aktif', [], 'id')
                        : __('pendataan.auth.login_gagal', [], 'id'),
                };

                throw ValidationException::withMessages(['email' => $pesan]);
            }
        }

        throw ValidationException::withMessages([
            'email' => __('pendataan.auth.login_gagal', [], 'id'),
        ]);
    }

    public function kataSandiAwalMasihDipakai(User $user, string $kataSandi): bool
    {
        $kataSandiAwal = config('pendataan.admin_password_awal');

        return $user->role_user === RoleUser::KetuaRT
            && is_string($kataSandiAwal)
            && $kataSandiAwal !== ''
            && hash_equals($kataSandiAwal, $kataSandi);
    }
}

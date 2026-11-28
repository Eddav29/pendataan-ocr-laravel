<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\KategoriLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class KataSandiService
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function verifikasiSaatIni(User $user, string $kataSandi): bool
    {
        if (Hash::check($kataSandi, (string) $user->getAuthPassword())) {
            return true;
        }

        $this->auditLogger->catat(
            KategoriLog::Keamanan,
            'reauth_gagal',
            User::class,
            $user->id_user,
            aktor: $user,
        );

        return false;
    }

    public function ganti(User $user, string $kataSandiBaru): void
    {
        DB::transaction(function () use ($user, $kataSandiBaru): void {
            $user->forceFill(['password_hash' => $kataSandiBaru])->save();
            $this->auditLogger->catat(
                KategoriLog::Keamanan,
                'kata_sandi_diubah',
                User::class,
                $user->id_user,
                aktor: $user,
            );
        });

        session()->forget('wajib_ganti_kata_sandi');
        session()->regenerate();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\KategoriLog;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AturUlangKataSandiRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class AturUlangKataSandiController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('publik.atur-ulang-kata-sandi', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function store(
        AturUlangKataSandiRequest $request,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $kredensial = $request->safe()->only(['token', 'email', 'password']);
        $kredensial['status_aktif'] = StatusAkun::Aktif->value;

        $status = Password::reset(
            $kredensial,
            function (User $user, string $kataSandi) use ($auditLogger): void {
                DB::transaction(function () use ($user, $kataSandi, $auditLogger): void {
                    $user->forceFill(['password_hash' => $kataSandi])->save();
                    event(new PasswordReset($user));
                    $auditLogger->catat(
                        KategoriLog::Keamanan,
                        'kata_sandi_direset',
                        User::class,
                        $user->id_user,
                    );
                });
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', __('pendataan.auth.reset_kata_sandi_berhasil', [], 'id'));
        }

        return back()->withErrors([
            'email' => __('pendataan.auth.reset_kata_sandi_gagal', [], 'id'),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\AutentikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('publik.masuk');
    }

    public function store(LoginRequest $request, AutentikasiService $autentikasi): RedirectResponse
    {
        $user = $autentikasi->masuk(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
            (string) $request->ip(),
        );

        $request->session()->regenerate();
        $request->session()->put('session_version', $user->session_version);

        if ($autentikasi->kataSandiAwalMasihDipakai($user, (string) $request->validated('password'))) {
            $request->session()->put('wajib_ganti_kata_sandi', true);

            return redirect()->route('akun.kata-sandi');
        }

        return redirect()->intended(route($user->role_user->rutaBeranda()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('beranda')
            ->with('status', __('pendataan.auth.logout_berhasil', [], 'id'));
    }
}

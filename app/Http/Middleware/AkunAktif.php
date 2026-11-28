<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class AkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if (! $pengguna instanceof User) {
            throw new AuthenticationException;
        }

        $akunAktif = $pengguna->getAttribute('status_aktif') === StatusAkun::Aktif;
        $wargaTerhubung = $pengguna->getAttribute('role_user') !== RoleUser::Warga
            || $pengguna->id_penduduk !== null;

        if (! $akunAktif || ! $wargaTerhubung) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $pesan = __('pendataan.akun_tidak_aktif', [], 'id');

            if (Route::has('login')) {
                return redirect()->route('login')->with('error', $pesan);
            }

            abort(403, $pesan);
        }

        return $next($request);
    }
}

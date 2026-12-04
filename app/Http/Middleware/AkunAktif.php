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
        $perluPenduduk = in_array($pengguna->role_user, [RoleUser::Warga, RoleUser::Sekretaris], true);
        $wargaTerhubung = ! $perluPenduduk || $pengguna->id_penduduk !== null;
        $sesiSesuai = (int) $request->session()->get('session_version', 0) === $pengguna->session_version;

        if (! $akunAktif || ! $wargaTerhubung || ! $sesiSesuai) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $pesan = $sesiSesuai
                ? __('pendataan.akun_tidak_aktif', [], 'id')
                : 'Sesi berakhir karena hak akses akun berubah. Silakan masuk kembali.';

            if (Route::has('login')) {
                return redirect()->route('login')->with('error', $pesan);
            }

            abort(403, $pesan);
        }

        return $next($request);
    }
}

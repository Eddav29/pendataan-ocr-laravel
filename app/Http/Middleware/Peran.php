<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RoleUser;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Peran
{
    public function handle(Request $request, Closure $next, string ...$peranDiizinkan): Response
    {
        if ($peranDiizinkan === []) {
            throw new InvalidArgumentException('Minimal satu peran harus ditentukan.');
        }

        $peran = [];

        foreach ($peranDiizinkan as $namaPeran) {
            $nilaiPeran = RoleUser::tryFrom($namaPeran);

            if ($nilaiPeran === null) {
                throw new InvalidArgumentException('Peran middleware tidak dikenal.');
            }

            $peran[] = $nilaiPeran;
        }

        $pengguna = $request->user();

        if (! $pengguna instanceof User) {
            throw new AuthenticationException;
        }

        if (! in_array($pengguna->role_user, $peran, true)) {
            Log::channel('keamanan')->warning('Akses ditolak karena peran tidak sesuai.', [
                'id_user' => $pengguna->id_user,
                'nama_rute' => $request->route()?->getName(),
                'peran' => $pengguna->role_user->value,
            ]);

            abort(403);
        }

        return $next($request);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\KategoriLog;
use App\Enums\RoleUser;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Peran
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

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

        $peranCocok = in_array($pengguna->role_user, $peran, true)
            || ($pengguna->role_user === RoleUser::Sekretaris && in_array(RoleUser::Warga, $peran, true));

        if (! $peranCocok) {
            Log::channel('keamanan')->warning('Akses ditolak karena peran tidak sesuai.', [
                'id_user' => $pengguna->id_user,
                'nama_rute' => $request->route()?->getName(),
                'peran' => $pengguna->role_user->value,
            ]);

            abort(403);
        }

        $response = $next($request);

        if (
            $pengguna->role_user === RoleUser::Sekretaris
            && $request->isMethod('GET')
            && $response->getStatusCode() >= 200
            && $response->getStatusCode() < 300
        ) {
            $this->auditLogger->catat(
                KategoriLog::Keamanan,
                'sekretaris.akses_baca',
                'Rute',
                nilaiBaru: [
                    'nama_rute' => $request->route()?->getName(),
                    'metode' => $request->method(),
                    'status_http' => $response->getStatusCode(),
                ],
                aktor: $pengguna,
            );
        }

        return $response;
    }
}

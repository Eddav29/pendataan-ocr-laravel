<?php

declare(strict_types=1);

use App\Exceptions\AturanBisnisException;
use App\Exceptions\OcrGagalException;
use App\Exceptions\SistemSibukException;
use App\Http\Middleware\AkunAktif;
use App\Http\Middleware\Peran;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SesiKoreksi;
use App\Http\Middleware\WajibGantiKataSandi;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'peran' => Peran::class,
            'akun.aktif' => AkunAktif::class,
            'sesi.koreksi' => SesiKoreksi::class,
            'sandi.awal' => WajibGantiKataSandi::class,
        ]);
        $middleware->trimStrings(except: ['kata_sandi_saat_ini']);
        $middleware->redirectGuestsTo(static fn (): string => route('login'));
        $middleware->redirectUsersTo(static function (): string {
            $user = auth()->user();

            if (! $user instanceof User) {
                throw new LogicException('Pengguna terautentikasi tidak tersedia untuk pengalihan.');
            }

            return route($user->role_user->rutaBeranda());
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['kata_sandi_saat_ini']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->report(function (AturanBisnisException $exception): bool {
            Log::info('Aturan bisnis menolak permintaan.', [
                'kode' => $exception->kode,
            ]);

            return false;
        });

        $exceptions->report(function (OcrGagalException $exception): bool {
            Log::warning('Permintaan ke layanan OCR gagal.', [
                'status_http' => $exception->statusHttp,
                'kode_layanan' => $exception->kodeLayanan,
            ]);

            return false;
        });

        $exceptions->render(function (
            AturanBisnisException $exception,
            Request $request,
        ): JsonResponse|RedirectResponse {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['aturan' => $exception->getMessage()]);
        });

        $exceptions->render(function (
            SistemSibukException $exception,
            Request $request,
        ): ?JsonResponse {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json(['message' => $exception->getMessage()], 503);
        });
    })->create();

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WajibGantiKataSandi
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->session()->get('wajib_ganti_kata_sandi') === true
            && ! $request->routeIs('akun.kata-sandi*', 'logout')
        ) {
            return redirect()
                ->route('akun.kata-sandi')
                ->with('galat', __('pendataan.auth.wajib_ganti_kata_sandi', [], 'id'));
        }

        return $next($request);
    }
}

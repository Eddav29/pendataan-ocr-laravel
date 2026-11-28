<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LupaKataSandiRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class LupaKataSandiController extends Controller
{
    public function create(): View
    {
        return view('publik.lupa-kata-sandi');
    }

    public function store(LupaKataSandiRequest $request): RedirectResponse
    {
        Password::sendResetLink([
            'email' => $request->validated('email'),
            'status_aktif' => StatusAkun::Aktif->value,
        ]);

        return back()->with(
            'status',
            __('pendataan.auth.reset_kata_sandi_dikirim', [], 'id'),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\RoleUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GantiKataSandiRequest;
use App\Models\User;
use App\Services\Auth\KataSandiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GantiKataSandiController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return view('akun.ganti-kata-sandi', [
            'layout' => $user->role_user === RoleUser::Warga ? 'layouts.warga' : 'layouts.ketua-rt',
            'user' => $user,
        ]);
    }

    public function update(
        GantiKataSandiRequest $request,
        KataSandiService $kataSandi,
    ): RedirectResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        if (! $kataSandi->verifikasiSaatIni($user, (string) $request->validated('kata_sandi_saat_ini'))) {
            throw ValidationException::withMessages([
                'kata_sandi_saat_ini' => __('pendataan.auth.kata_sandi_saat_ini_salah', [], 'id'),
            ]);
        }

        $kataSandi->ganti($user, (string) $request->validated('password'));

        return redirect()
            ->route($user->role_user->rutaBeranda())
            ->with('status', __('pendataan.auth.kata_sandi_diubah', [], 'id'));
    }
}

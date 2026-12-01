<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\RoleUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PerbaruiProfilRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return view('akun.profil', [
            'layout' => $user->role_user === RoleUser::Warga ? 'layouts.warga' : 'layouts.ketua-rt',
            'user' => $user,
        ]);
    }

    public function update(PerbaruiProfilRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $user->forceFill($request->validated())->save();

        return to_route('akun.profil')->with('status', 'Profil berhasil diperbarui.');
    }
}

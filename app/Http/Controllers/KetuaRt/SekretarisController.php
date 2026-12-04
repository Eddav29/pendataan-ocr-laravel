<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Enums\KategoriLog;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\KataSandiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SekretarisController extends Controller
{
    public function index(): View
    {
        $kolomAman = ['id_user', 'nama', 'email', 'role_user', 'status_aktif', 'id_penduduk'];

        return view('ketua-rt.sekretaris.index', [
            'daftarSekretaris' => User::query()
                ->select($kolomAman)
                ->with('penduduk:id_penduduk,nama_lengkap')
                ->where('role_user', RoleUser::Sekretaris)
                ->orderBy('nama')
                ->paginate(20),
            'calonSekretaris' => User::query()
                ->select($kolomAman)
                ->with('penduduk:id_penduduk,nama_lengkap')
                ->where('role_user', RoleUser::Warga)
                ->where('status_aktif', StatusAkun::Aktif)
                ->whereNotNull('id_penduduk')
                ->whereHas('penduduk')
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function store(
        Request $request,
        KataSandiService $kataSandiService,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'id_user' => ['required', 'integer', 'exists:users,id_user'],
            'kata_sandi_saat_ini' => ['required', 'string', 'max:255'],
        ]);
        $aktor = $request->user();
        abort_unless($aktor instanceof User, 401);

        if (! $kataSandiService->verifikasiSaatIni($aktor, $validated['kata_sandi_saat_ini'])) {
            throw ValidationException::withMessages([
                'kata_sandi_saat_ini' => 'Konfirmasi kata sandi tidak sesuai.',
            ]);
        }

        DB::transaction(function () use ($validated, $aktor, $auditLogger): void {
            $target = User::query()
                ->whereKey((int) $validated['id_user'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $target->role_user === RoleUser::Warga
                    && $target->status_aktif === StatusAkun::Aktif
                    && $target->id_penduduk !== null
                    && $target->penduduk()->exists(),
                422,
            );

            $target->role_user = RoleUser::Sekretaris;
            $target->session_version++;
            $target->save();

            $auditLogger->catat(
                KategoriLog::Administratif,
                'sekretaris.ditunjuk',
                User::class,
                $target->id_user,
                ['role' => RoleUser::Warga->value],
                ['role' => RoleUser::Sekretaris->value, 'id_penduduk' => $target->id_penduduk],
                $aktor,
            );
        }, 3);

        return back()->with('status', 'Sekretaris berhasil ditunjuk.');
    }

    public function destroy(
        Request $request,
        int $idUser,
        KataSandiService $kataSandiService,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'kata_sandi_saat_ini' => ['required', 'string', 'max:255'],
        ]);
        $aktor = $request->user();
        abort_unless($aktor instanceof User, 401);

        if (! $kataSandiService->verifikasiSaatIni($aktor, $validated['kata_sandi_saat_ini'])) {
            throw ValidationException::withMessages([
                'kata_sandi_saat_ini' => 'Konfirmasi kata sandi tidak sesuai.',
            ]);
        }

        DB::transaction(function () use ($aktor, $idUser, $auditLogger): void {
            $target = User::query()->whereKey($idUser)->lockForUpdate()->firstOrFail();
            abort_unless($target->role_user === RoleUser::Sekretaris, 404);
            abort_unless($target->id_user !== $aktor->id_user, 422);

            $target->role_user = RoleUser::Warga;
            $target->session_version++;
            $target->save();

            $auditLogger->catat(
                KategoriLog::Administratif,
                'sekretaris.dicabut',
                User::class,
                $target->id_user,
                ['role' => RoleUser::Sekretaris->value],
                ['role' => RoleUser::Warga->value, 'id_penduduk' => $target->id_penduduk],
                $aktor,
            );
        }, 3);

        return back()->with('status', 'Akses Sekretaris berhasil dicabut.');
    }
}

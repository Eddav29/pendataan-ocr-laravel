<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Enums\KategoriLog;
use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\KetuaRt\AkunRequest;
use App\Models\Penduduk;
use App\Models\PengajuanLayanan;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\KataSandiService;
use App\Support\Masker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AkunController extends Controller
{
    /** @var list<string> */
    private const KOLOM_AMAN = [
        'id_user', 'nama', 'email', 'role_user', 'status_aktif', 'id_penduduk', 'created_at', 'updated_at',
    ];

    public function index(Request $request): View
    {
        $statusDiizinkan = array_map(
            static fn (StatusAkun $status): string => (string) $status->value,
            StatusAkun::cases(),
        );
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in($statusDiizinkan)],
            'role' => ['nullable', Rule::in(array_map(static fn (RoleUser $role): string => $role->value, RoleUser::cases()))],
        ]);
        $kataCari = trim((string) ($filter['cari'] ?? ''));
        $status = isset($filter['status']) ? (int) $filter['status'] : null;
        $role = $filter['role'] ?? null;

        $query = User::query()
            ->select(self::KOLOM_AMAN)
            ->with(['penduduk' => static fn ($query) => $query->withTrashed()->select(['id_penduduk', 'nama_lengkap'])])
            ->when($kataCari !== '', static function (Builder $query) use ($kataCari): void {
                $pola = '%'.$kataCari.'%';
                $query->where(static function (Builder $subquery) use ($pola): void {
                    $subquery->where('nama', 'like', $pola)
                        ->orWhere('email', 'like', $pola)
                        ->orWhereHas('penduduk', static function (Builder $penduduk) use ($pola): void {
                            $penduduk->withTrashed()->where('nama_lengkap', 'like', $pola);
                        });
                });
            })
            ->when($role !== null, static fn (Builder $query): Builder => $query->where('role_user', $role))
            ->when($status !== null, static fn (Builder $query): Builder => $query->where('status_aktif', $status));

        return view('ketua-rt.akun.index', [
            'daftarAkun' => $query->orderBy('nama')->paginate(20)->withQueryString(),
            'cari' => $kataCari,
            'statusTerpilih' => $status,
            'roleTerpilih' => $role,
            'daftarRole' => RoleUser::cases(),
            'statusAkun' => StatusAkun::cases(),
            'labelStatus' => $this->labelStatus(),
        ]);
    }

    public function show(int $idUser): View
    {
        $user = User::query()
            ->select(self::KOLOM_AMAN)
            ->with(['penduduk' => static fn ($query) => $query->withTrashed()->select(['id_penduduk', 'nama_lengkap'])])
            ->findOrFail($idUser);

        return view('ketua-rt.akun.show', [
            'akun' => $user,
            'labelStatus' => $this->labelStatus()[$user->status_aktif->value],
        ]);
    }

    public function cariPenduduk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kecuali_akun' => ['nullable', 'integer', 'min:1'],
        ]);
        $kataCari = trim((string) ($validated['q'] ?? ''));

        if (mb_strlen($kataCari) < 2) {
            return response()->json(['data' => []]);
        }

        $kecualiAkun = isset($validated['kecuali_akun']) ? (int) $validated['kecuali_akun'] : null;
        $pola = '%'.$kataCari.'%';

        $daftar = Penduduk::query()
            ->select(['id_penduduk', 'nama_lengkap', 'nik', 'id_kk'])
            ->with(['kartuKeluarga:id_kk,id_wilayah', 'kartuKeluarga.wilayah:id_wilayah,nama_jalan,nomor_rumah,blok,rt,rw'])
            ->where(static function (Builder $query) use ($pola): void {
                $query->where('nama_lengkap', 'like', $pola)
                    ->orWhere('nik', 'like', $pola);
            })
            ->where(static function (Builder $query) use ($kecualiAkun): void {
                $query->whereDoesntHave('user');

                if ($kecualiAkun !== null) {
                    $query->orWhereHas('user', static fn (Builder $user): Builder => $user->whereKey($kecualiAkun));
                }
            })
            ->orderBy('nama_lengkap')
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $daftar->map(static function (Penduduk $penduduk): array {
                $wilayah = $penduduk->kartuKeluarga?->wilayah;
                $alamat = $wilayah === null
                    ? ''
                    : trim($wilayah->nama_jalan.' No. '.$wilayah->nomor_rumah.($wilayah->blok !== null && $wilayah->blok !== '' ? ' Blok '.$wilayah->blok : ''));

                return [
                    'id' => $penduduk->id_penduduk,
                    'label' => $penduduk->nama_lengkap,
                    'keterangan' => trim('NIK '.Masker::nik($penduduk->nik).($alamat !== '' ? ' · '.$alamat : '')),
                ];
            })->all(),
        ]);
    }

    public function create(): View
    {
        return view('ketua-rt.akun.form', [
            'akun' => null,
            'daftarRole' => [RoleUser::Warga, RoleUser::KetuaRT],
            'statusAkun' => StatusAkun::cases(),
            'labelStatus' => $this->labelStatus(),
        ]);
    }

    public function store(AkunRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $aktor = $request->user();
        abort_unless($aktor instanceof User, 401);
        $data = $request->validatedData();

        $akun = DB::transaction(function () use ($data, $aktor, $auditLogger): User {
            $akun = User::query()->create([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'password_hash' => $data['password'],
                'role_user' => $data['role_user'],
                'status_aktif' => (int) $data['status_aktif'],
                'id_penduduk' => $data['id_penduduk'] ?? null,
            ]);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'akun.dibuat',
                User::class,
                $akun->id_user,
                null,
                $this->nilaiAudit($akun),
                $aktor,
            );

            return $akun;
        }, 3);

        return redirect()
            ->route('ketua-rt.akun.index')
            ->with('status', 'Akun '.$akun->nama.' berhasil dibuat.');
    }

    public function edit(int $idUser): View
    {
        $akun = User::query()
            ->with(['penduduk' => static fn ($query) => $query->withTrashed()->select(['id_penduduk', 'nama_lengkap'])])
            ->findOrFail($idUser);

        return view('ketua-rt.akun.form', [
            'akun' => $akun,
            'daftarRole' => [RoleUser::Warga, RoleUser::KetuaRT],
            'statusAkun' => StatusAkun::cases(),
            'labelStatus' => $this->labelStatus(),
        ]);
    }

    public function update(AkunRequest $request, int $idUser, AuditLogger $auditLogger): RedirectResponse
    {
        $aktor = $request->user();
        abort_unless($aktor instanceof User, 401);
        $data = $request->validatedData();

        DB::transaction(function () use ($idUser, $data, $aktor, $auditLogger): void {
            $target = User::query()->whereKey($idUser)->lockForUpdate()->firstOrFail();
            $nilaiLama = $this->nilaiAudit($target);

            if ($target->role_user === RoleUser::Sekretaris) {
                $target->nama = $data['nama'];
                $target->email = $data['email'];
                $target->save();

                $auditLogger->catat(
                    KategoriLog::Administratif,
                    'akun.diperbarui',
                    User::class,
                    $target->id_user,
                    $nilaiLama,
                    $this->nilaiAudit($target),
                    $aktor,
                );

                return;
            }

            $idPendudukBaru = null;

            if (isset($data['id_penduduk'])) {
                $idPendudukBaru = (int) $data['id_penduduk'];

                if ($idPendudukBaru < 1) {
                    $this->tolak('Data Penduduk tidak valid.');
                }
            }
            $roleBaru = RoleUser::from((string) $data['role_user']);
            $statusBaru = StatusAkun::from((int) $data['status_aktif']);
            $kataSandiBaru = isset($data['password']) && $data['password'] !== '' ? $data['password'] : null;

            $berubahSensitif = $target->role_user !== $roleBaru
                || $target->status_aktif !== $statusBaru
                || $target->id_penduduk !== $idPendudukBaru
                || $kataSandiBaru !== null;

            if ($target->id_user === $aktor->id_user && $berubahSensitif) {
                $this->tolak('Role, status, penduduk, dan kata sandi akun sendiri tidak dapat diubah dari halaman ini.');
            }

            $tetapKetuaAktif = $roleBaru === RoleUser::KetuaRT && $statusBaru === StatusAkun::Aktif;

            if ($target->role_user === RoleUser::KetuaRT && $target->status_aktif === StatusAkun::Aktif && ! $tetapKetuaAktif) {
                $masihAdaKetuaLain = User::query()
                    ->whereKeyNot($target->id_user)
                    ->where('role_user', RoleUser::KetuaRT)
                    ->where('status_aktif', StatusAkun::Aktif)
                    ->exists();

                if (! $masihAdaKetuaLain) {
                    $this->tolak('Minimal satu akun Ketua RT aktif harus tetap ada.');
                }
            }

            $target->nama = $data['nama'];
            $target->email = $data['email'];
            $target->role_user = $roleBaru;
            $target->status_aktif = $statusBaru;
            $target->id_penduduk = $idPendudukBaru;

            if ($kataSandiBaru !== null) {
                $target->password_hash = $kataSandiBaru;
            }

            if ($berubahSensitif) {
                $target->session_version++;
            }

            $target->save();

            $auditLogger->catat(
                KategoriLog::Administratif,
                'akun.diperbarui',
                User::class,
                $target->id_user,
                $nilaiLama,
                $this->nilaiAudit($target),
                $aktor,
            );
        }, 3);

        return redirect()
            ->route('ketua-rt.akun.index')
            ->with('status', 'Akun berhasil diperbarui.');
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

        DB::transaction(function () use ($idUser, $aktor, $auditLogger): void {
            $target = User::query()->whereKey($idUser)->lockForUpdate()->firstOrFail();

            if ($target->role_user === RoleUser::Sekretaris) {
                $this->tolak('Akun Sekretaris dicabut melalui halaman Manajemen Sekretaris, bukan dihapus.');
            }

            if ($target->id_user === $aktor->id_user) {
                $this->tolak('Akun sendiri tidak dapat dihapus.');
            }

            if ($target->role_user === RoleUser::KetuaRT && $target->status_aktif === StatusAkun::Aktif) {
                $masihAdaKetuaLain = User::query()
                    ->whereKeyNot($target->id_user)
                    ->where('role_user', RoleUser::KetuaRT)
                    ->where('status_aktif', StatusAkun::Aktif)
                    ->exists();

                if (! $masihAdaKetuaLain) {
                    $this->tolak('Minimal satu akun Ketua RT aktif harus tetap ada.');
                }
            }

            $memilikiRiwayat = $target->pengajuan()->exists()
                || PengajuanLayanan::query()->where('id_pemohon', $target->id_user)->exists();

            if ($memilikiRiwayat) {
                $this->tolak('Akun ini memiliki riwayat pengajuan atau layanan. Nonaktifkan akun alih-alih menghapus.');
            }

            $auditLogger->catat(
                KategoriLog::Administratif,
                'akun.dihapus',
                User::class,
                $target->id_user,
                $this->nilaiAudit($target),
                null,
                $aktor,
            );

            $target->notifications()->delete();
            $target->delete();
        }, 3);

        return redirect()
            ->route('ketua-rt.akun.index')
            ->with('status', 'Akun berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function nilaiAudit(User $akun): array
    {
        return [
            'nama' => $akun->nama,
            'email' => $akun->email,
            'role' => $akun->role_user->value,
            'status' => $akun->status_aktif->value,
            'id_penduduk' => $akun->id_penduduk,
        ];
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['akun' => $pesan]);
    }

    /** @return array<int, string> */
    private function labelStatus(): array
    {
        return [
            StatusAkun::Nonaktif->value => 'Nonaktif',
            StatusAkun::Aktif->value => 'Aktif',
            StatusAkun::MenungguVerifikasiEmail->value => 'Menunggu verifikasi email',
            StatusAkun::MenungguPersetujuan->value => 'Menunggu persetujuan',
        ];
    }
}

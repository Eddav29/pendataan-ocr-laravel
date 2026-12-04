<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        ]);
        $kataCari = trim((string) ($filter['cari'] ?? ''));
        $status = isset($filter['status']) ? (int) $filter['status'] : null;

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
            ->when($status !== null, static fn (Builder $query): Builder => $query->where('status_aktif', $status));

        return view('ketua-rt.akun.index', [
            'daftarAkun' => $query->orderBy('nama')->paginate(20)->withQueryString(),
            'cari' => $kataCari,
            'statusTerpilih' => $status,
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

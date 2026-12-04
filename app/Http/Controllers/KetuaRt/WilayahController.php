<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Enums\KategoriLog;
use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\DataUsulan;
use App\Models\KartuKeluarga;
use App\Models\Wilayah;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WilayahController extends Controller
{
    /** @var list<string> */
    private const KOLOM_ALAMAT = ['nama_jalan', 'nomor_rumah', 'blok', 'rt', 'rw'];

    public function index(Request $request): View
    {
        return $this->tampilkan($request);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $alamat = $this->normalisasi($this->validasi($request));
        DB::transaction(function () use ($alamat, $auditLogger): void {
            $this->pastikanAlamatUnik($alamat);
            $wilayah = Wilayah::query()->create($alamat);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'wilayah.dibuat',
                Wilayah::class,
                $wilayah->id_wilayah,
                nilaiBaru: $alamat,
            );

        });

        return redirect()->route('ketua-rt.wilayah.index')->with('success', 'Wilayah berhasil ditambahkan.');
    }

    public function edit(Request $request, Wilayah $wilayah): View
    {
        abort_unless($this->termasukRtIni($wilayah), 404);

        return $this->tampilkan($request, $wilayah);
    }

    public function update(Request $request, Wilayah $wilayah, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($this->termasukRtIni($wilayah), 404);
        $alamat = $this->normalisasi($this->validasi($request));

        DB::transaction(function () use ($wilayah, $alamat, $auditLogger): void {
            $terkunci = $this->queryRtIni()
                ->whereKey($wilayah->id_wilayah)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanAlamatUnik($alamat, $terkunci->id_wilayah);
            $nilaiLama = $terkunci->only(self::KOLOM_ALAMAT);
            $terkunci->update($alamat);

            $auditLogger->catat(
                KategoriLog::Administratif,
                'wilayah.diperbarui',
                Wilayah::class,
                $terkunci->id_wilayah,
                $nilaiLama,
                $alamat,
            );
        });

        return redirect()->route('ketua-rt.wilayah.index')->with('success', 'Wilayah berhasil diperbarui.');
    }

    public function destroy(Wilayah $wilayah, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($this->termasukRtIni($wilayah), 404);

        $hasil = DB::transaction(function () use ($wilayah, $auditLogger): array {
            $terkunci = $this->queryRtIni()
                ->whereKey($wilayah->id_wilayah)
                ->lockForUpdate()
                ->firstOrFail();
            $kkAktif = KartuKeluarga::query()
                ->where('id_wilayah', $terkunci->id_wilayah)
                ->lockForUpdate()
                ->first(['id_kk']);
            $pengajuanAktif = DataUsulan::query()
                ->where('wilayah_usulan', $terkunci->id_wilayah)
                ->whereHas('pengajuan', static fn (Builder $query): Builder => $query->whereIn('status', [
                    StatusPengajuan::Pending->value,
                    StatusPengajuan::Revisi->value,
                ]))
                ->lockForUpdate()
                ->first(['id_pengajuan']);

            if ($kkAktif !== null || $pengajuanAktif !== null) {
                return [
                    'berhasil' => false,
                    'kk_aktif' => $kkAktif !== null,
                    'pengajuan_aktif' => $pengajuanAktif !== null,
                ];
            }

            $nilaiLama = $terkunci->only(self::KOLOM_ALAMAT);
            $terkunci->delete();
            $auditLogger->catat(
                KategoriLog::Administratif,
                'wilayah.dihapus',
                Wilayah::class,
                $terkunci->id_wilayah,
                $nilaiLama,
                ['hasil' => 'soft_deleted'],
            );

            return [
                'berhasil' => true,
                'kk_aktif' => false,
                'pengajuan_aktif' => false,
            ];
        });

        if (! $hasil['berhasil']) {
            $auditLogger->catat(
                KategoriLog::Administratif,
                'wilayah.penghapusan_ditolak_dipakai',
                Wilayah::class,
                $wilayah->id_wilayah,
                nilaiBaru: [
                    'hasil' => 'ditolak',
                    'kk_aktif' => $hasil['kk_aktif'],
                    'pengajuan_aktif' => $hasil['pengajuan_aktif'],
                ],
            );

            throw ValidationException::withMessages([
                'wilayah' => 'Wilayah tidak dapat dihapus karena masih memiliki KK aktif atau pengajuan berjalan.',
            ]);
        }

        return redirect()->route('ketua-rt.wilayah.index')->with('success', 'Wilayah berhasil dihapus dari daftar aktif. Riwayat tetap disimpan.');
    }

    private function tampilkan(Request $request, ?Wilayah $wilayahForm = null): View
    {
        $validated = $request->validate(['cari' => ['nullable', 'string', 'max:150']]);
        $kataCari = trim((string) ($validated['cari'] ?? ''));
        $query = $this->queryRtIni()->withCount('kartuKeluarga');

        if ($kataCari !== '') {
            $pola = '%'.$kataCari.'%';
            $query->where(static function (Builder $subquery) use ($pola): void {
                $subquery->where('nama_jalan', 'like', $pola)
                    ->orWhere('nomor_rumah', 'like', $pola)
                    ->orWhere('blok', 'like', $pola);
            });
        }

        return view('ketua-rt.wilayah.index', [
            'daftarWilayah' => $query->orderBy('nama_jalan')->orderBy('nomor_rumah')->paginate(20)->withQueryString(),
            'wilayahForm' => $wilayahForm,
            'cari' => $kataCari,
            'rt' => $this->rtIni(),
            'rw' => $this->rwIni(),
        ]);
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_jalan' => ['required', 'string', 'max:150'],
            'nomor_rumah' => ['required', 'string', 'max:20'],
            'blok' => ['nullable', 'string', 'max:10'],
            'rt' => ['required', 'string', 'max:5', 'in:'.$this->rtIni()],
            'rw' => ['required', 'string', 'max:5', 'in:'.$this->rwIni()],
        ]);
    }

    /**
     * @param  array<string, mixed>  $alamat
     * @return array{nama_jalan: string, nomor_rumah: string, blok: string|null, rt: string, rw: string}
     */
    private function normalisasi(array $alamat): array
    {
        $namaJalan = Str::squish((string) $alamat['nama_jalan']);
        $nomorRumah = Str::squish((string) $alamat['nomor_rumah']);
        $blok = trim((string) ($alamat['blok'] ?? ''));

        return [
            'nama_jalan' => mb_convert_case($namaJalan, MB_CASE_TITLE, 'UTF-8'),
            'nomor_rumah' => mb_strtoupper($nomorRumah, 'UTF-8'),
            'blok' => $blok === '' ? null : mb_strtoupper(Str::squish($blok), 'UTF-8'),
            'rt' => $this->rtIni(),
            'rw' => $this->rwIni(),
        ];
    }

    /** @param array{nama_jalan: string, nomor_rumah: string, blok: string|null, rt: string, rw: string} $alamat */
    private function pastikanAlamatUnik(array $alamat, ?int $kecualiId = null): void
    {
        $query = Wilayah::withTrashed()
            ->whereRaw("LOWER(REGEXP_REPLACE(TRIM(nama_jalan), '[[:space:]]+', ' ')) = ?", [mb_strtolower($alamat['nama_jalan'], 'UTF-8')])
            ->whereRaw('LOWER(TRIM(nomor_rumah)) = ?', [mb_strtolower($alamat['nomor_rumah'], 'UTF-8')])
            ->where('rt', $alamat['rt'])
            ->where('rw', $alamat['rw']);

        if ($alamat['blok'] === null) {
            $query->whereNull('blok');
        } else {
            $query->whereRaw('LOWER(TRIM(blok)) = ?', [mb_strtolower($alamat['blok'], 'UTF-8')]);
        }

        if ($kecualiId !== null) {
            $query->where('id_wilayah', '<>', $kecualiId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'nama_jalan' => 'Kombinasi alamat tersebut sudah terdaftar, termasuk pada wilayah yang telah dihapus.',
            ]);
        }
    }

    /** @return Builder<Wilayah> */
    private function queryRtIni(): Builder
    {
        return Wilayah::query()
            ->where('rt', $this->rtIni())
            ->where('rw', $this->rwIni());
    }

    private function termasukRtIni(Wilayah $wilayah): bool
    {
        return $wilayah->rt === $this->rtIni() && $wilayah->rw === $this->rwIni();
    }

    private function rtIni(): string
    {
        return (string) config('pendataan.wilayah.rt');
    }

    private function rwIni(): string
    {
        return (string) config('pendataan.wilayah.rw');
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Nik;

use App\Enums\JenisDokumen;
use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Exceptions\SistemSibukException;
use App\Models\DataUsulan;
use App\Models\DokumenIdentitas;
use App\Models\Penduduk;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class DokumenIdentitasGuard
{
    public function __construct(private DatabaseManager $database) {}

    public function normalisasi(JenisDokumen $jenis, string $nomor): string
    {
        $normal = trim($nomor);

        if ($jenis === JenisDokumen::KTP) {
            return app(NikGuard::class)->normalisasi($normal);
        }

        $normal = preg_replace('/[^A-Za-z0-9]+/u', '', mb_strtoupper($normal, 'UTF-8'));

        if (! is_string($normal) || $normal === '') {
            throw new AturanBisnisException(__('pendataan.dokumen_tidak_valid', [], 'id'), 'dokumen_tidak_valid');
        }

        return $normal;
    }

    public function dengan(JenisDokumen $jenis, string $nomor, \Closure $callback): mixed
    {
        $normal = $this->normalisasi($jenis, $nomor);
        $kunci = self::namaKunci($jenis, $normal);
        $koneksi = $this->database->connection();
        $timeout = max(1, (int) config('pendataan.nik_lock_timeout', 5));
        $berhasil = (int) $koneksi->selectOne('SELECT GET_LOCK(?, ?) AS ok', [$kunci, $timeout])->ok;

        if ($berhasil !== 1) {
            throw new SistemSibukException;
        }

        try {
            return $koneksi->transaction(function () use ($koneksi, $kunci, $callback): mixed {
                $dimiliki = (int) $koneksi->selectOne(
                    'SELECT IS_USED_LOCK(?) = CONNECTION_ID() AS owned',
                    [$kunci],
                )->owned;

                if ($dimiliki !== 1) {
                    throw new SistemSibukException;
                }

                return $callback();
            }, 3);
        } finally {
            try {
                $koneksi->selectOne('SELECT RELEASE_LOCK(?)', [$kunci]);
            } catch (Throwable $exception) {
                Log::warning('Gagal melepas kunci advisory dokumen.', [
                    'exception' => $exception::class,
                ]);
            }
        }
    }

    public static function namaKunci(JenisDokumen $jenis, string $nomorNormal): string
    {
        return 'pendataan:dokumen:'.Str::lower($jenis->value).':'.md5($nomorNormal);
    }

    public function pastikanBelumAda(JenisDokumen $jenis, string $nomor): void
    {
        $normal = $this->normalisasi($jenis, $nomor);
        $kolom = match ($jenis) {
            JenisDokumen::SIM => 'nomor_sim',
            JenisDokumen::KTM => 'nim',
            JenisDokumen::KTP => 'nik',
        };

        $pendudukAda = Penduduk::query()
            ->whereNotNull($kolom)
            ->pluck($kolom)
            ->contains(fn (mixed $nilai): bool => is_string($nilai) && $this->normalisasi($jenis, $nilai) === $normal);

        if ($pendudukAda) {
            throw new AturanBisnisException(__('pendataan.dokumen_sudah_terdaftar', [], 'id'), 'dokumen_sudah_terdaftar');
        }

        $statusMenghalangi = [
            StatusPengajuan::Pending->value,
            StatusPengajuan::Revisi->value,
            StatusPengajuan::Disetujui->value,
        ];

        $usulanAda = DataUsulan::query()
            ->whereNotNull($kolom)
            ->whereHas('pengajuan', fn ($query) => $query->whereIn('status', $statusMenghalangi))
            ->pluck($kolom)
            ->contains(fn (mixed $nilai): bool => is_string($nilai) && $this->normalisasi($jenis, $nilai) === $normal);

        if ($usulanAda) {
            throw new AturanBisnisException(__('pendataan.dokumen_dalam_pengajuan', [], 'id'), 'dokumen_dalam_pengajuan');
        }

        $dokumenAda = DokumenIdentitas::query()
            ->where('jenis_dokumen', $jenis->value)
            ->whereNotNull('nomor_dokumen')
            ->whereHas('pengajuan', fn ($query) => $query->whereIn('status', $statusMenghalangi))
            ->pluck('nomor_dokumen')
            ->contains(fn (mixed $nilai): bool => is_string($nilai) && $this->normalisasi($jenis, $nilai) === $normal);

        if ($dokumenAda) {
            throw new AturanBisnisException(__('pendataan.dokumen_dalam_pengajuan', [], 'id'), 'dokumen_dalam_pengajuan');
        }
    }
}

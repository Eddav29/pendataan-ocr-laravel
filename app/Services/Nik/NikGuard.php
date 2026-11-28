<?php

declare(strict_types=1);

namespace App\Services\Nik;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\AturanBisnisException;
use App\Exceptions\SistemSibukException;
use App\Models\Penduduk;
use App\Support\NikNormalizer;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

class NikGuard
{
    private int $lockTimeout;

    public function __construct(private DatabaseManager $database)
    {
        $this->lockTimeout = (int) config('pendataan.nik_lock_timeout', 5);
    }

    public static function namaKunci(string $nikTernormalisasi): string
    {
        return 'pendataan:nik:'.md5($nikTernormalisasi);
    }

    public function normalisasi(string $nik): string
    {
        $nikTernormalisasi = NikNormalizer::normalisasi($nik);

        if ($nikTernormalisasi === null) {
            throw new AturanBisnisException(__('pendataan.nik_tidak_valid', [], 'id'), 'nik_tidak_valid');
        }

        return $nikTernormalisasi;
    }

    public function dengan(string $nik, \Closure $callback): mixed
    {
        $nikTernormalisasi = $this->normalisasi($nik);
        $namaKunci = self::namaKunci($nikTernormalisasi);
        $koneksi = $this->database->connection();

        $hasilKunci = (int) $koneksi->selectOne(
            'SELECT GET_LOCK(?, ?) AS ok',
            [$namaKunci, $this->lockTimeout],
        )->ok;

        if ($hasilKunci !== 1) {
            throw new SistemSibukException;
        }

        try {
            return $koneksi->transaction(function () use ($koneksi, $namaKunci, $nikTernormalisasi, $callback): mixed {
                $kunciMasihDipegang = (int) $koneksi->selectOne(
                    'SELECT IS_USED_LOCK(?) = CONNECTION_ID() AS owned',
                    [$namaKunci],
                )->owned;

                if ($kunciMasihDipegang !== 1) {
                    throw new SistemSibukException;
                }

                return $callback($nikTernormalisasi);
            }, 3);
        } finally {
            try {
                $koneksi->selectOne('SELECT RELEASE_LOCK(?)', [$namaKunci]);
            } catch (Throwable $exception) {
                Log::warning('Gagal melepas kunci advisory NIK.', [
                    'exception' => $exception::class,
                ]);
            }
        }
    }

    public function pastikanBelumAda(
        string $nik,
        ?int $kecualikanIdPengajuan = null,
        ?int $kecualikanIdPenduduk = null,
    ): void {
        $penduduk = Penduduk::withTrashed()->where('nik', $nik);

        if ($kecualikanIdPenduduk !== null) {
            $penduduk->where('id_penduduk', '!=', $kecualikanIdPenduduk);
        }

        if ($penduduk->exists()) {
            throw new AturanBisnisException(__('pendataan.nik_sudah_terdaftar', [], 'id'), 'nik_sudah_terdaftar');
        }

        $pengajuan = $this->database->table('pengajuan_pendataan')
            ->join('data_usulan', 'data_usulan.id_pengajuan', '=', 'pengajuan_pendataan.id_pengajuan')
            ->where('data_usulan.nik', $nik)
            ->whereIn('pengajuan_pendataan.status', [
                StatusPengajuan::Pending->value,
                StatusPengajuan::Revisi->value,
            ])
            ->whereIn('pengajuan_pendataan.jenis_pengajuan', [
                JenisPengajuan::PendataanAwal->value,
                JenisPengajuan::TambahAnggota->value,
            ]);

        if ($kecualikanIdPengajuan !== null) {
            $pengajuan->where('pengajuan_pendataan.id_pengajuan', '!=', $kecualikanIdPengajuan);
        }

        if ($pengajuan->exists()) {
            throw new AturanBisnisException(__('pendataan.nik_dalam_pengajuan', [], 'id'), 'nik_dalam_pengajuan');
        }
    }

    public static function petakanPelanggaranUnique(QueryException $exception): ?AturanBisnisException
    {
        $kodeMysql = $exception->errorInfo[1] ?? null;

        if ((int) $kodeMysql !== 1062) {
            return null;
        }

        return new AturanBisnisException(__('pendataan.nik_duplikat_umum', [], 'id'), 'nik_sudah_terdaftar');
    }
}

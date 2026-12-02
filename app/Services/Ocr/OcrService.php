<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Enums\JenisDokumen;
use App\Enums\StatusEkstraksi;
use App\Exceptions\AturanBisnisException;
use App\Exceptions\OcrGagalException;
use App\Services\Berkas\PengolahGambar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class OcrService
{
    private const string KUNCI_SESI = 'wizard.ocr';

    public function __construct(
        private readonly PengolahGambar $pengolahGambar,
        private readonly OcrClient $ocrClient,
        private readonly OcrResultMapper $mapper,
    ) {}

    public function proses(UploadedFile $foto, JenisDokumen $jenis): HasilEkstraksi
    {
        $gambar = $this->pengolahGambar->olah($foto);
        $lama = $this->keadaanSaatIni();

        if (is_string($lama['token'] ?? null)) {
            $this->pengolahGambar->hapusSementara($lama['token']);
        }

        session()->forget(self::KUNCI_SESI);
        $token = $this->pengolahGambar->simpanSementara($gambar);
        $requestId = (string) Str::uuid();

        try {
            $hasil = $this->ocrClient->ekstrak($gambar->isiJpeg, $jenis, $requestId);
        } catch (OcrGagalException $exception) {
            if ($exception->fileDitolak()) {
                $this->pengolahGambar->hapusSementara($token);

                throw new AturanBisnisException(
                    (string) __('pendataan.ocr.berkas_ditolak_layanan'),
                    'berkas_ditolak_layanan',
                );
            }

            $this->simpanKeadaan(
                $token,
                $jenis,
                null,
                [],
                [],
                [],
                true,
            );

            return new HasilEkstraksi(
                StatusEkstraksi::Manual,
                $jenis,
                [],
                [],
                [],
                [],
                true,
                (string) __('pendataan.ocr.manual'),
            );
        } catch (\Throwable $exception) {
            $this->pengolahGambar->hapusSementara($token);
            session()->forget(self::KUNCI_SESI);

            throw $exception;
        }

        if ($hasil->status === 'quality_failed') {
            $this->pengolahGambar->hapusSementara($token);

            return new HasilEkstraksi(
                StatusEkstraksi::KualitasBuruk,
                $jenis,
                [],
                [],
                [],
                array_map(
                    static fn (string $alasan): string => (string) __("pendataan.ocr.kualitas.{$alasan}"),
                    $hasil->alasanKualitas,
                ),
                false,
                (string) __('pendataan.ocr.quality_failed'),
            );
        }

        $saran = $this->mapper->petakan($hasil);
        $this->simpanKeadaan(
            $token,
            $jenis,
            $saran->nomorDokumen,
            $saran->nilai,
            $saran->periksaKembali,
            $saran->kosong,
            false,
        );

        return new HasilEkstraksi(
            StatusEkstraksi::Ok,
            $jenis,
            $saran->nilai,
            $saran->periksaKembali,
            $saran->kosong,
            [],
            true,
            (string) __('pendataan.ocr.ok'),
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function keadaanSaatIni(): ?array
    {
        $keadaan = session(self::KUNCI_SESI);

        return is_array($keadaan) ? $keadaan : null;
    }

    public function lupakan(): void
    {
        $keadaan = $this->keadaanSaatIni();

        if (is_string($keadaan['token'] ?? null)) {
            $this->pengolahGambar->hapusSementara($keadaan['token']);
        }

        session()->forget(self::KUNCI_SESI);
    }

    /**
     * @param  array<string, ?string>  $saran
     * @param  list<string>  $periksaKembali
     * @param  list<string>  $kosong
     */
    private function simpanKeadaan(
        string $token,
        JenisDokumen $jenis,
        ?string $nomorDokumen,
        array $saran,
        array $periksaKembali,
        array $kosong,
        bool $modeManual,
    ): void {
        session()->put(self::KUNCI_SESI, [
            'token' => $token,
            'jenis_dokumen' => $jenis->value,
            'nomor_dokumen' => $nomorDokumen,
            'saran' => $saran,
            'periksa_kembali' => $periksaKembali,
            'kosong' => $kosong,
            'mode_manual' => $modeManual,
            'waktu' => now()->toIso8601String(),
        ]);
    }
}

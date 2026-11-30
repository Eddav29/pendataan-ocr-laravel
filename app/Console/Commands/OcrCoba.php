<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\JenisDokumen;
use App\Exceptions\AturanBisnisException;
use App\Exceptions\OcrGagalException;
use App\Services\Berkas\PengolahGambar;
use App\Services\Ocr\OcrClient;
use App\Services\Ocr\OcrResultMapper;
use App\Support\Masker;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class OcrCoba extends Command
{
    protected $signature = 'ocr:coba {berkas} {jenis=KTP}';

    protected $description = 'Menguji ekstraksi OCR terhadap berkas gambar lokal.';

    public function handle(
        PengolahGambar $pengolahGambar,
        OcrClient $ocrClient,
        OcrResultMapper $mapper,
    ): int {
        if ($this->laravel->isProduction()) {
            $this->error('Perintah ocr:coba tidak diizinkan di lingkungan produksi.');

            return self::FAILURE;
        }

        $jalur = (string) $this->argument('berkas');
        $jenis = JenisDokumen::tryFrom((string) $this->argument('jenis'));

        if (! is_file($jalur) || ! is_readable($jalur)) {
            $this->error('Berkas lokal tidak ditemukan atau tidak dapat dibaca.');

            return self::FAILURE;
        }

        if (! $jenis instanceof JenisDokumen) {
            $this->error('Jenis dokumen harus KTP, SIM, atau KTM.');

            return self::FAILURE;
        }

        $mime = mime_content_type($jalur);
        $foto = new UploadedFile(
            $jalur,
            'dokumen.jpg',
            is_string($mime) ? $mime : null,
            UPLOAD_ERR_OK,
            true,
        );

        try {
            $gambar = $pengolahGambar->olah($foto);
            $hasil = $ocrClient->ekstrak($gambar->isiJpeg, $jenis, (string) Str::uuid());
        } catch (AturanBisnisException|OcrGagalException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line("status: {$hasil->status}");

        foreach ($hasil->alasanKualitas as $alasan) {
            $this->line("alasan_kualitas: {$alasan}");
        }

        if ($hasil->status === 'ok') {
            $saran = $mapper->petakan($hasil);

            foreach ($saran->nilai as $nama => $nilai) {
                $nilaiTampil = $nama === 'nik' ? Masker::nik($nilai) : $nilai;
                $this->line("{$nama}: ".($nilaiTampil ?? '—'));
            }

            $this->line('periksa_kembali: '.implode(', ', $saran->periksaKembali));
            $this->line('kosong: '.implode(', ', $saran->kosong));
        }

        $this->line("processing_ms: {$hasil->processingMs}");

        return self::SUCCESS;
    }
}

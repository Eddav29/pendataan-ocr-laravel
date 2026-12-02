<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Enums\JenisDokumen;
use App\Exceptions\OcrGagalException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OcrClient
{
    private const array FIELD_DIIZINKAN = [
        'nik',
        'nama_lengkap',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'status_perkawinan',
        'golongan_darah',
        'alamat',
        'rt_rw',
        'kelurahan_desa',
        'kecamatan',
        'agama',
        'kewarganegaraan',
        'berlaku_hingga',
        'kota_kabupaten',
        'provinsi',
        'pekerjaan',
        'masa_berlaku',
        'diterbitkan_oleh',
        'golongan_sim',
        'kampus',
        'jurusan',
        'nomor_dokumen',
    ];

    public function ekstrak(string $isiJpeg, JenisDokumen $jenis, string $requestId): HasilOcr
    {
        $requestId = $this->requestIdAman($requestId);
        $url = trim((string) config('ocr.url', ''));
        $kunci = (string) config('ocr.service_key', '');

        if ($url === '' || $kunci === '') {
            $this->catatGagal($requestId, null, 'konfigurasi', 'konfigurasi_kosong', 0);

            throw new OcrGagalException(
                (string) __('pendataan.ocr.konfigurasi_salah'),
                konfigurasiKosong: true,
            );
        }

        $percobaan = 0;
        $maksimalPercobaan = max(1, (int) config('ocr.retries', 1) + 1);
        $batasDetik = max(1, (int) config('ocr.timeout', 25));
        $jedaMs = max(0, (int) config('ocr.retry_delay_ms', 1000));
        $batasWaktu = hrtime(true) + ($batasDetik * 1_000_000_000);
        $respons = null;
        $exceptionKoneksi = null;

        for ($percobaanSaatIni = 1; $percobaanSaatIni <= $maksimalPercobaan; $percobaanSaatIni++) {
            $sisaNanodetik = $batasWaktu - hrtime(true);
            if ($sisaNanodetik <= 0) {
                break;
            }

            $sisaDetik = max(0.001, $sisaNanodetik / 1_000_000_000);
            $timeoutKoneksi = min((float) config('ocr.connect_timeout', 5), $sisaDetik);
            $exceptionKoneksi = null;
            $respons = null;

            try {
                $percobaan++;
                $respons = Http::withHeaders([
                    'X-Service-Key' => $kunci,
                    'X-Request-Id' => $requestId,
                ])
                    ->connectTimeout($timeoutKoneksi)
                    ->timeout($sisaDetik)
                    ->attach('file', $isiJpeg, 'dokumen.jpg', ['Content-Type' => 'image/jpeg'])
                    ->post(
                        rtrim($url, '/').'/v1/ocr/extract',
                        ['document_type' => $jenis->value],
                    );
            } catch (ConnectionException $exception) {
                $exceptionKoneksi = $exception;
            }

            $bolehCobaLagi = $percobaanSaatIni < $maksimalPercobaan
                && ($exceptionKoneksi instanceof ConnectionException
                    || $respons->serverError());

            if (! $bolehCobaLagi) {
                break;
            }

            $sisaNanodetik = $batasWaktu - hrtime(true);
            if ($sisaNanodetik <= 0) {
                break;
            }

            $jedaMikrodetik = min(
                $jedaMs * 1000,
                intdiv($sisaNanodetik, 1000),
            );
            if ($jedaMikrodetik > 0) {
                usleep($jedaMikrodetik);
            }
        }

        if ($exceptionKoneksi instanceof ConnectionException && $respons === null) {
            $kode = $batasWaktu - hrtime(true) <= 0 ? 'ocr_timeout' : 'koneksi_gagal';
            $this->catatGagal($requestId, null, 'layanan', $kode, $percobaan);

            throw new OcrGagalException(
                (string) __('pendataan.ocr.layanan_tidak_tersedia'),
                kodeLayanan: $kode,
            );
        }

        if ($respons === null) {
            $this->catatGagal($requestId, null, 'layanan', 'ocr_timeout', $percobaan);

            throw new OcrGagalException(
                (string) __('pendataan.ocr.layanan_tidak_tersedia'),
                kodeLayanan: 'ocr_timeout',
            );
        }

        $requestIdRespons = $this->requestIdAman(
            (string) ($respons->header('X-Request-Id') ?: $requestId),
        );

        if ($respons->status() !== 200) {
            $statusHttp = $respons->status();
            $kode = $this->kodeGalat($respons->json('code'));
            $kategori = $statusHttp === 401
                ? 'konfigurasi'
                : (in_array($statusHttp, [413, 415, 422], true) ? 'berkas_ditolak' : 'layanan');

            $this->catatGagal(
                $requestIdRespons,
                $statusHttp,
                $kategori,
                $kode ?? 'respons_gagal',
                $percobaan,
            );

            if ($statusHttp === 401) {
                Log::channel('keamanan')->error('ocr.kunci_ditolak', [
                    'request_id' => $requestIdRespons,
                ]);
            }

            throw new OcrGagalException(
                (string) __('pendataan.ocr.layanan_tidak_tersedia'),
                $statusHttp,
                $kode,
            );
        }

        $decoded = json_decode($respons->body());
        $payload = $respons->json();
        $hasil = is_object($decoded)
            && is_object($decoded->quality ?? null)
            && is_object($decoded->fields ?? null)
            && is_array($payload)
            ? $this->validasiHasil($payload, $jenis, $requestIdRespons)
            : null;

        if (! $hasil instanceof HasilOcr) {
            $this->catatGagal($requestIdRespons, 200, 'layanan', 'respons_tidak_valid', $percobaan);

            throw new OcrGagalException(
                (string) __('pendataan.ocr.layanan_tidak_tersedia'),
                200,
                'invalid_response',
            );
        }

        Log::info('ocr.selesai', [
            'request_id' => $requestIdRespons,
            'jenis' => $jenis->value,
            'status' => $hasil->status,
            'processing_ms' => $hasil->processingMs,
            'jumlah_percobaan' => $percobaan,
        ]);

        return $hasil;
    }

    public function sehat(): bool
    {
        $url = trim((string) config('ocr.url', ''));

        if ($url === '') {
            return false;
        }

        try {
            $respons = Http::timeout((int) config('ocr.health_timeout', 5))
                ->get(rtrim($url, '/').'/health');

            return $respons->status() === 200
                && $respons->json('status') === 'ok';
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validasiHasil(
        array $payload,
        JenisDokumen $jenis,
        string $requestId,
    ): ?HasilOcr {
        $status = $payload['status'] ?? null;
        $documentType = $payload['document_type'] ?? null;
        $quality = $payload['quality'] ?? null;
        $fields = $payload['fields'] ?? null;
        $missingFields = $payload['missing_fields'] ?? null;
        $processingMs = $payload['processing_ms'] ?? null;
        $idRespons = $payload['request_id'] ?? null;

        if (
            ! in_array($status, ['ok', 'quality_failed'], true)
            || $documentType !== $jenis->value
            || ! is_array($quality)
            || ! is_bool($quality['acceptable'] ?? null)
            || ! is_array($quality['reasons'] ?? null)
            || ! is_array($fields)
            || ! is_array($missingFields)
            || ! array_is_list($missingFields)
            || ! is_int($processingMs)
            || $processingMs < 0
            || ! is_string($idRespons)
            || $idRespons === ''
        ) {
            return null;
        }

        $reasons = $quality['reasons'];

        foreach ($reasons as $reason) {
            if (! is_string($reason) || ! in_array($reason, ['blur', 'too_dark', 'too_bright'], true)) {
                return null;
            }
        }

        foreach ($missingFields as $missingField) {
            if (! is_string($missingField)) {
                return null;
            }
        }

        if (($status === 'ok') !== $quality['acceptable']) {
            return null;
        }

        if ($status === 'quality_failed' && $fields !== []) {
            return null;
        }

        $mappedFields = [];

        foreach (self::FIELD_DIIZINKAN as $field) {
            if (! array_key_exists($field, $fields)) {
                continue;
            }

            $nilai = $fields[$field];

            if (
                ! is_array($nilai)
                || ! array_key_exists('value', $nilai)
                || (! is_string($nilai['value']) && $nilai['value'] !== null)
                || ! isset($nilai['confidence'])
                || ! is_numeric($nilai['confidence'])
            ) {
                return null;
            }

            $confidence = (float) $nilai['confidence'];

            if (! is_finite($confidence) || $confidence < 0 || $confidence > 1) {
                return null;
            }

            $mappedFields[$field] = [
                'value' => $nilai['value'],
                'confidence' => $confidence,
            ];
        }

        return new HasilOcr(
            $status,
            $requestId,
            $jenis,
            $quality['acceptable'],
            array_values($reasons),
            $mappedFields,
            array_values(array_filter(
                $missingFields,
                static fn (string $field): bool => in_array($field, self::FIELD_DIIZINKAN, true),
            )),
            $processingMs,
        );
    }

    private function requestIdAman(string $requestId): string
    {
        return preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/', $requestId) === 1
            ? $requestId
            : (string) Str::uuid();
    }

    private function kodeGalat(mixed $kode): ?string
    {
        $kodeDiizinkan = [
            'unauthorized',
            'file_too_large',
            'unsupported_media',
            'invalid_request',
            'service_busy',
            'ocr_timeout',
            'internal_error',
        ];

        return is_string($kode) && in_array($kode, $kodeDiizinkan, true) ? $kode : null;
    }

    private function catatGagal(
        string $requestId,
        ?int $statusHttp,
        string $kategori,
        string $kode,
        int $percobaan,
    ): void {
        Log::warning('ocr.gagal', [
            'request_id' => $requestId,
            'kode' => $kode,
            'status_http' => $statusHttp,
            'kategori' => $kategori,
            'jumlah_percobaan' => $percobaan,
        ]);
    }
}

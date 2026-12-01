<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Enums\JenisDokumen;
use App\Enums\JenisKelamin;
use App\Enums\StatusPerkawinan;
use App\Support\AlamatKtpBuilder;
use App\Support\NikNormalizer;
use DateTimeImmutable;
use DateTimeZone;

class OcrResultMapper
{
    public function petakan(HasilOcr $hasil): SaranForm
    {
        $pemetaan = match ($hasil->jenis) {
            JenisDokumen::KTP => [
                'nik' => 'nik',
                'nama_lengkap' => 'nama_lengkap',
                'tempat_lahir' => 'tempat_lahir',
                'tanggal_lahir' => 'tanggal_lahir',
                'jenis_kelamin' => 'jenis_kelamin',
                'status_perkawinan' => 'status_perkawinan',
                'nomor_dokumen' => 'nomor_dokumen',
                'golongan_darah' => 'golongan_darah',
                'golongan_sim' => 'golongan_sim',
                'kewarganegaraan' => 'kewarganegaraan',
                'alamat' => 'alamat_ktp_sumber',
                'rt_rw' => 'rt_rw',
                'kelurahan_desa' => 'kelurahan_desa',
                'kecamatan' => 'kecamatan',
                'kota_kabupaten' => 'kabupaten_kota',
                'provinsi' => 'provinsi',
                'pekerjaan' => 'pekerjaan',
            ],
            JenisDokumen::SIM => [
                'nama_lengkap' => 'nama_lengkap',
                'tempat_lahir' => 'tempat_lahir',
                'tanggal_lahir' => 'tanggal_lahir',
                'jenis_kelamin' => 'jenis_kelamin',
                'nomor_dokumen' => 'nomor_dokumen',
                'golongan_darah' => 'golongan_darah',
                'golongan_sim' => 'golongan_sim',
                'pekerjaan' => 'pekerjaan',
            ],
            JenisDokumen::KTM => [
                'nama_lengkap' => 'nama_lengkap',
                'kampus' => 'kampus',
                'nomor_dokumen' => 'nomor_dokumen',
                'jurusan' => 'jurusan',
            ],
        };

        $nilai = [];
        $periksaKembali = [];
        $kosong = [];
        $nomorDokumen = null;
        $ambang = (float) config('ocr.min_confidence', 0.60);

        foreach ($pemetaan as $kunciOcr => $kunciForm) {
            $field = $hasil->fields[$kunciOcr] ?? null;
            $raw = is_array($field) ? $field['value'] : null;
            $missing = in_array($kunciOcr, $hasil->missingFields, true);
            $terpetakan = $missing ? null : $this->normalisasiNilai($kunciOcr, $raw);

            if ($kunciOcr === 'nomor_dokumen') {
                $nomorDokumen = $terpetakan;
                if ($hasil->jenis === JenisDokumen::SIM) {
                    $nilai['nomor_sim'] = $terpetakan;
                } elseif ($hasil->jenis === JenisDokumen::KTM) {
                    $nilai['nim'] = $terpetakan;
                }
            } else {
                $nilai[$kunciForm] = $terpetakan;
            }

            if ($terpetakan === null) {
                $kosong[] = $kunciForm;
            }

            if (
                is_array($field)
                && isset($field['confidence'])
                && $field['confidence'] < $ambang
            ) {
                $periksaKembali[] = $kunciForm;
            }
        }

        if ($hasil->jenis === JenisDokumen::KTP) {
            $alamatKtp = AlamatKtpBuilder::susun([
                'alamat_ktp_sumber' => $nilai['alamat_ktp_sumber'] ?? null,
                'rt_rw' => $nilai['rt_rw'] ?? null,
                'kelurahan_desa' => $nilai['kelurahan_desa'] ?? null,
                'kecamatan' => $nilai['kecamatan'] ?? null,
                'kabupaten_kota' => $nilai['kabupaten_kota'] ?? null,
                'provinsi' => $nilai['provinsi'] ?? null,
            ]);

            unset(
                $nilai['alamat_ktp_sumber'],
                $nilai['rt_rw'],
                $nilai['kelurahan_desa'],
                $nilai['kecamatan'],
                $nilai['kabupaten_kota'],
                $nilai['provinsi'],
            );

            $nilai['alamat_ktp'] = $alamatKtp;
            if ($alamatKtp === null) {
                $kosong[] = 'alamat_ktp';
            }
        }

        return new SaranForm(
            $nilai,
            array_values(array_unique($periksaKembali)),
            array_values(array_unique($kosong)),
            $nomorDokumen,
        );
    }

    private function normalisasiNilai(string $kunci, mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }

        $teks = preg_replace('/\s+/u', ' ', trim($nilai));

        if (! is_string($teks) || $teks === '') {
            return null;
        }

        return match ($kunci) {
            'nik' => NikNormalizer::normalisasi($teks),
            'tanggal_lahir' => $this->tanggalValid($teks),
            'jenis_kelamin' => $this->jenisKelamin($teks),
            'status_perkawinan' => $this->statusPerkawinan($teks),
            'nomor_dokumen' => mb_strlen($teks, 'UTF-8') <= 50 ? $teks : null,
            default => $teks,
        };
    }

    private function tanggalValid(string $nilai): ?string
    {
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $nilai) !== 1) {
            return null;
        }

        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $tanggal === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $tanggal->format('Y-m-d') !== $nilai
            || (int) $tanggal->format('Y') < 1900
            || $tanggal > new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'))
        ) {
            return null;
        }

        return $nilai;
    }

    private function jenisKelamin(string $nilai): ?string
    {
        $kunci = mb_strtolower($nilai, 'UTF-8');
        $kunci = preg_replace('/[\s_-]+/u', '', $kunci);

        return match ($kunci) {
            'l', 'lakilaki' => JenisKelamin::LakiLaki->value,
            'p', 'perempuan' => JenisKelamin::Perempuan->value,
            default => null,
        };
    }

    private function statusPerkawinan(string $nilai): ?string
    {
        $kunci = mb_strtolower($nilai, 'UTF-8');
        $kunci = preg_replace('/[\s_-]+/u', '', $kunci);

        return match ($kunci) {
            'belumkawin' => StatusPerkawinan::BelumKawin->value,
            'kawin' => StatusPerkawinan::Kawin->value,
            'ceraihidup' => StatusPerkawinan::CeraiHidup->value,
            'ceraimati' => StatusPerkawinan::CeraiMati->value,
            default => null,
        };
    }
}

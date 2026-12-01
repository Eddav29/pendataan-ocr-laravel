<?php

declare(strict_types=1);

namespace App\Support;

final class AlamatKtpBuilder
{
    /**
     * @param  array<string, mixed>  $sumber
     */
    public static function susun(array $sumber): ?string
    {
        $bagian = [];

        $alamat = self::teks($sumber['alamat'] ?? $sumber['alamat_ktp_sumber'] ?? null);
        if ($alamat !== null) {
            $bagian[] = $alamat;
        }

        $rt = self::normalisasiPemisahWilayah($sumber['rt'] ?? null);
        $rw = self::normalisasiPemisahWilayah($sumber['rw'] ?? null);
        if ($rt !== null || $rw !== null) {
            $wilayah = [];
            if ($rt !== null) {
                $wilayah[] = 'RT '.$rt;
            }
            if ($rw !== null) {
                $wilayah[] = 'RW '.$rw;
            }
            $bagian[] = implode('/', $wilayah);
        } elseif (is_string($sumber['rt_rw'] ?? null) && trim((string) $sumber['rt_rw']) !== '') {
            $rtRw = preg_split('/\s*\/\s*/', trim((string) $sumber['rt_rw']));
            if (is_array($rtRw) && count($rtRw) === 2) {
                $rt = self::normalisasiPemisahWilayah($rtRw[0]);
                $rw = self::normalisasiPemisahWilayah($rtRw[1]);
                if ($rt !== null && $rw !== null) {
                    $bagian[] = 'RT '.$rt.'/RW '.$rw;
                }
            }
        }

        $kelurahan = self::teks($sumber['kelurahan_desa'] ?? null);
        if ($kelurahan !== null) {
            $bagian[] = self::denganLabel($kelurahan, 'Kelurahan');
        }

        $kecamatan = self::teks($sumber['kecamatan'] ?? null);
        if ($kecamatan !== null) {
            $bagian[] = self::denganLabel($kecamatan, 'Kecamatan');
        }

        $kabupatenKota = self::teks($sumber['kabupaten_kota'] ?? null);
        if ($kabupatenKota !== null) {
            $bagian[] = self::denganLabelWilayah($kabupatenKota);
        }

        $provinsi = self::teks($sumber['provinsi'] ?? null);
        if ($provinsi !== null) {
            $bagian[] = self::denganLabel($provinsi, 'Provinsi');
        }

        return $bagian === [] ? null : implode(', ', $bagian);
    }

    private static function teks(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }

        $teks = preg_replace('/\s+/u', ' ', trim($nilai));
        if (! is_string($teks) || $teks === '') {
            return null;
        }

        return rtrim($teks, ',; ');
    }

    private static function normalisasiPemisahWilayah(mixed $nilai): ?string
    {
        $teks = self::teks($nilai);
        if ($teks === null) {
            return null;
        }

        $teks = preg_replace('/\b(RT|RW)\b[:\s]*/iu', '', $teks) ?? $teks;
        $teks = preg_replace('/[^0-9]/', '', $teks) ?? '';

        return $teks === '' ? null : str_pad($teks, 3, '0', STR_PAD_LEFT);
    }

    private static function denganLabel(string $teks, string $label): string
    {
        if (preg_match('/\b(Kelurahan|Desa|Kecamatan|Provinsi|Kabupaten|Kota)\b/iu', $teks) === 1) {
            return $teks;
        }

        return $label.' '.$teks;
    }

    private static function denganLabelWilayah(string $teks): string
    {
        if (preg_match('/\b(Kabupaten|Kota)\b/iu', $teks) === 1) {
            return $teks;
        }

        return 'Kota '.$teks;
    }
}

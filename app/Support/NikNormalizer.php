<?php

declare(strict_types=1);

namespace App\Support;

class NikNormalizer
{
    public static function normalisasi(?string $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $angka = preg_replace('/[^0-9]/', '', $nilai);

        return is_string($angka) && strlen($angka) === 16 ? $angka : null;
    }

    public static function valid(?string $nilai): bool
    {
        return self::normalisasi($nilai) !== null;
    }
}

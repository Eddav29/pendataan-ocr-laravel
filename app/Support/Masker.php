<?php

declare(strict_types=1);

namespace App\Support;

class Masker
{
    public static function nik(?string $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        $nik = NikNormalizer::normalisasi($nilai);

        return $nik === null
            ? str_repeat('*', 16)
            : substr($nik, 0, 4).str_repeat('*', 12);
    }
}

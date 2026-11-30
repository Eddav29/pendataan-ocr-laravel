<?php

declare(strict_types=1);

namespace App\Services\Berkas;

final readonly class GambarTernormalisasi
{
    public function __construct(
        public string $isiJpeg,
        public int $lebar,
        public int $tinggi,
        public int $ukuran,
    ) {}
}

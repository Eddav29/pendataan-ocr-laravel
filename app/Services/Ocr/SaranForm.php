<?php

declare(strict_types=1);

namespace App\Services\Ocr;

final readonly class SaranForm
{
    /**
     * @param  array<string, ?string>  $nilai
     * @param  list<string>  $periksaKembali
     * @param  list<string>  $kosong
     */
    public function __construct(
        public array $nilai,
        public array $periksaKembali,
        public array $kosong,
        public ?string $nomorDokumen,
    ) {}
}

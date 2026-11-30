<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Enums\JenisDokumen;
use App\Enums\StatusEkstraksi;

final readonly class HasilEkstraksi
{
    /**
     * @param  array<string, ?string>  $saran
     * @param  list<string>  $periksaKembali
     * @param  list<string>  $kosong
     * @param  list<string>  $alasanKualitas
     */
    public function __construct(
        public StatusEkstraksi $status,
        public JenisDokumen $jenisDokumen,
        public array $saran,
        public array $periksaKembali,
        public array $kosong,
        public array $alasanKualitas,
        public bool $gambarTersimpan,
        public string $pesan,
    ) {}
}

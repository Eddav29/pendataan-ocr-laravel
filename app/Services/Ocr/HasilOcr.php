<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Enums\JenisDokumen;

final readonly class HasilOcr
{
    /**
     * @param  list<string>  $alasanKualitas
     * @param  array<string, array{value: ?string, confidence: float}>  $fields
     * @param  list<string>  $missingFields
     */
    public function __construct(
        public string $status,
        public string $requestId,
        public JenisDokumen $jenis,
        public bool $kualitasDapatDiterima,
        public array $alasanKualitas,
        public array $fields,
        public array $missingFields,
        public int $processingMs,
    ) {}
}

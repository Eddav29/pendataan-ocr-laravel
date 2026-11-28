<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class OcrGagalException extends RuntimeException
{
    public function __construct(
        string $pesan,
        public readonly ?int $statusHttp = null,
        public readonly ?string $kodeLayanan = null,
    ) {
        parent::__construct($pesan);
    }
}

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
        private readonly bool $konfigurasiKosong = false,
    ) {
        parent::__construct($pesan);
    }

    public function fileDitolak(): bool
    {
        return in_array($this->statusHttp, [413, 415, 422], true);
    }

    public function konfigurasiSalah(): bool
    {
        return $this->konfigurasiKosong || $this->statusHttp === 401;
    }

    public function layananTidakTersedia(): bool
    {
        return ! $this->fileDitolak() && ! $this->konfigurasiSalah();
    }
}

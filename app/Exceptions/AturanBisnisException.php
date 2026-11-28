<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class AturanBisnisException extends RuntimeException
{
    public function __construct(string $pesan, public readonly ?string $kode = null)
    {
        parent::__construct($pesan);
    }
}

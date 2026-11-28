<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class SistemSibukException extends HttpException
{
    public function __construct(string $pesan = 'Sistem sedang sibuk, coba lagi.')
    {
        parent::__construct(503, $pesan);
    }
}

<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Str;

class DokumentasiRute
{
    public static function termasuk(Route $route): bool
    {
        return Str::is(
            (array) config('pendataan.dokumentasi_rute', []),
            $route->uri(),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusEkstraksi: string
{
    case Ok = 'ok';
    case KualitasBuruk = 'quality_failed';
    case Manual = 'manual';
}

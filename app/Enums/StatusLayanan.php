<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusLayanan: string
{
    case Pending = 'Pending';
    case Diproses = 'Diproses';
    case Revisi = 'Revisi';
    case Ditolak = 'Ditolak';
    case Selesai = 'Selesai';
}

<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleUser: string
{
    case Warga = 'Warga';
    case KetuaRT = 'KetuaRT';

    public function rutaBeranda(): string
    {
        return match ($this) {
            self::Warga => 'warga.dashboard',
            self::KetuaRT => 'ketua-rt.dashboard',
        };
    }
}

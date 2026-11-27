<?php

namespace App\Enums;

enum StatusAkun: int
{
    case Nonaktif = 0;
    case Aktif = 1;
    case MenungguVerifikasiEmail = 2;
    case MenungguPersetujuan = 3;
}

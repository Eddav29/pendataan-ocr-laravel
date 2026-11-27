<?php

namespace App\Enums;

enum StatusPengajuan: string
{
    case Pending = 'Pending';
    case Revisi = 'Revisi';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';
}

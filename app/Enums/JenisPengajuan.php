<?php

namespace App\Enums;

enum JenisPengajuan: string
{
    case PendataanAwal = 'PendataanAwal';
    case TambahKK = 'TambahKK';
    case UbahKK = 'UbahKK';
    case HapusKK = 'HapusKK';
    case TambahAnggota = 'TambahAnggota';
    case UbahAnggota = 'UbahAnggota';
    case HapusAnggota = 'HapusAnggota';
    case Lainnya = 'Lainnya';
}

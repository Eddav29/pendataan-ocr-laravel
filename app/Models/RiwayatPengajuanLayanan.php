<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatusLayanan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPengajuanLayanan extends Model
{
    /** @use HasFactory<Factory> */
    use HasFactory;

    protected $table = 'riwayat_pengajuan_layanan';

    protected $primaryKey = 'id_riwayat_layanan';

    protected $fillable = [
        'id_pengajuan_layanan',
        'id_user',
        'status',
        'catatan',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusLayanan::class,
            'waktu' => 'datetime',
        ];
    }

    /** @return BelongsTo<PengajuanLayanan, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanLayanan::class, 'id_pengajuan_layanan', 'id_pengajuan_layanan');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}

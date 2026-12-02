<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisiPengajuan extends Model
{
    protected $table = 'revisi_pengajuan';

    protected $primaryKey = 'id_revisi';

    public $timestamps = false;

    protected $fillable = [
        'id_pengajuan', 'id_validator', 'catatan', 'data_sebelum',
        'data_sesudah', 'diajukan_pada', 'diselesaikan_pada',
    ];

    protected function casts(): array
    {
        return [
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
            'diajukan_pada' => 'datetime',
            'diselesaikan_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<PengajuanPendataan, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanPendataan::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** @return BelongsTo<User, $this> */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_validator', 'id_user');
    }
    //
}

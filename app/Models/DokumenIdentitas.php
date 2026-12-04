<?php

namespace App\Models;

use App\Enums\JenisDokumen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property JenisDokumen $jenis_dokumen
 */
class DokumenIdentitas extends Model
{
    protected $table = 'dokumen_identitas';

    protected $primaryKey = 'id_dokumen';

    public $timestamps = false;

    protected $fillable = [
        'id_pengajuan', 'jenis_dokumen', 'nomor_dokumen', 'lokasi_berkas', 'waktu_unggah',
    ];

    protected function casts(): array
    {
        return [
            'jenis_dokumen' => JenisDokumen::class,
            'waktu_unggah' => 'datetime',
        ];
    }

    /** @return BelongsTo<PengajuanPendataan, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanPendataan::class, 'id_pengajuan', 'id_pengajuan');
    }
}

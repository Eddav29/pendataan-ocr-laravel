<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenLayanan extends Model
{
    /** @use HasFactory<Factory> */
    use HasFactory;

    protected $table = 'dokumen_layanan';

    protected $primaryKey = 'id_dokumen_layanan';

    protected $fillable = [
        'id_pengajuan_layanan',
        'jenis',
        'nama_asli',
        'lokasi_berkas',
        'mime_type',
        'ukuran',
        'waktu_unggah',
    ];

    protected function casts(): array
    {
        return [
            'waktu_unggah' => 'datetime',
        ];
    }

    /** @return BelongsTo<PengajuanLayanan, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanLayanan::class, 'id_pengajuan_layanan', 'id_pengajuan_layanan');
    }
}

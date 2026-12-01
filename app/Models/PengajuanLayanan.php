<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatusLayanan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanLayanan extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_layanan';

    protected $primaryKey = 'id_pengajuan_layanan';

    protected $fillable = [
        'kode_pengajuan',
        'id_layanan',
        'id_pemohon',
        'id_penduduk',
        'id_validator',
        'status',
        'data_pengajuan',
        'catatan_revisi',
        'alasan_penolakan',
        'tanggal_pengajuan',
        'tanggal_validasi',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusLayanan::class,
            'data_pengajuan' => 'array',
            'tanggal_pengajuan' => 'datetime',
            'tanggal_validasi' => 'datetime',
        ];
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(LayananAdministrasi::class, 'id_layanan', 'id_layanan');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pemohon', 'id_user');
    }

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'id_penduduk', 'id_penduduk');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_validator', 'id_user');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenLayanan::class, 'id_pengajuan_layanan', 'id_pengajuan_layanan');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPengajuanLayanan::class, 'id_pengajuan_layanan', 'id_pengajuan_layanan');
    }
}

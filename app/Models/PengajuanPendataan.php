<?php

namespace App\Models;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanPendataan extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_pendataan';

    protected $primaryKey = 'id_pengajuan';

    public $timestamps = false;

    protected $fillable = [
        'jenis_pengajuan', 'status', 'deskripsi_pengajuan', 'catatan_revisi',
        'alasan_penolakan', 'tanggal_pengajuan', 'tanggal_validasi', 'id_user',
        'id_validator', 'id_kk_target', 'id_penduduk_target', 'nik_aktif',
        'kode_pengajuan', 'access_token_hash', 'access_token_expired_at',
        'access_token_revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'jenis_pengajuan' => JenisPengajuan::class,
            'status' => StatusPengajuan::class,
            'tanggal_pengajuan' => 'datetime',
            'tanggal_validasi' => 'datetime',
            'access_token_expired_at' => 'datetime',
            'access_token_revoked_at' => 'datetime',
        ];
    }

    public function getNomorRegistrasiAttribute(): string
    {
        return 'PND-'.str_pad((string) $this->id_pengajuan, 6, '0', STR_PAD_LEFT);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_validator', 'id_user');
    }

    public function dataUsulan(): HasOne
    {
        return $this->hasOne(DataUsulan::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenIdentitas::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function kkTarget(): BelongsTo
    {
        return $this->belongsTo(KartuKeluarga::class, 'id_kk_target', 'id_kk')->withTrashed();
    }

    public function pendudukTarget(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'id_penduduk_target', 'id_penduduk')->withTrashed();
    }

    public function revisi(): HasMany
    {
        return $this->hasMany(RevisiPengajuan::class, 'id_pengajuan', 'id_pengajuan');
    }
}

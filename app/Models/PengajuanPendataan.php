<?php

namespace App\Models;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id_pengajuan
 * @property JenisPengajuan|null $jenis_pengajuan
 * @property StatusPengajuan|null $status
 * @property Carbon|null $tanggal_pengajuan
 * @property Carbon|null $tanggal_validasi
 * @property string|null $kode_pengajuan
 * @property-read DataUsulan|null $dataUsulan
 * @property-read KartuKeluarga|null $kkTarget
 * @property-read Penduduk|null $pendudukTarget
 */
class PengajuanPendataan extends Model
{
    /** @use HasFactory<Factory> */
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

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /** @return BelongsTo<User, $this> */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_validator', 'id_user');
    }

    /** @return HasOne<DataUsulan, $this> */
    public function dataUsulan(): HasOne
    {
        return $this->hasOne(DataUsulan::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** @return HasMany<DokumenIdentitas, $this> */
    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenIdentitas::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** @return BelongsTo<KartuKeluarga, $this> */
    public function kkTarget(): BelongsTo
    {
        return $this->belongsTo(KartuKeluarga::class, 'id_kk_target', 'id_kk')->withTrashed();
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function pendudukTarget(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'id_penduduk_target', 'id_penduduk')->withTrashed();
    }

    /** @return HasMany<RevisiPengajuan, $this> */
    public function revisi(): HasMany
    {
        return $this->hasMany(RevisiPengajuan::class, 'id_pengajuan', 'id_pengajuan');
    }
}

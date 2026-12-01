<?php

namespace App\Models;

use App\Enums\RoleKk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class KartuKeluarga extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kartu_keluarga';

    protected $primaryKey = 'id_kk';

    public $timestamps = true;

    protected $fillable = ['nomor_kk', 'id_wilayah'];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah', 'id_wilayah');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(Penduduk::class, 'id_kk', 'id_kk');
    }

    public function kepalaKeluarga(): HasOne
    {
        return $this->hasOne(Penduduk::class, 'id_kk', 'id_kk')
            ->where('role_kk', RoleKk::KepalaKeluarga);
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        $kata = trim((string) $kataKunci);

        if ($kata === '') {
            return $query;
        }

        $pola = '%'.$kata.'%';

        return $query->where(function (Builder $sub) use ($pola): void {
            $sub->where('nomor_kk', 'like', $pola)
                ->orWhereHas('wilayah', function (Builder $wilayahQuery) use ($pola): void {
                    $wilayahQuery->where('nama_jalan', 'like', $pola)
                        ->orWhere('nomor_rumah', 'like', $pola)
                        ->orWhere('blok', 'like', $pola);
                })
                ->orWhereHas('anggota', function (Builder $anggotaQuery) use ($pola): void {
                    $anggotaQuery->where('nama_lengkap', 'like', $pola);
                });
        });
    }
}

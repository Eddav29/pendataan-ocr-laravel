<?php

namespace App\Models;

use Database\Factories\WilayahFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Wilayah extends Model
{
    /** @use HasFactory<WilayahFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'wilayah';

    protected $primaryKey = 'id_wilayah';

    public $timestamps = true;

    protected $fillable = ['nama_jalan', 'nomor_rumah', 'blok', 'rt', 'rw'];

    /** @return HasMany<KartuKeluarga, $this> */
    public function kartuKeluarga(): HasMany
    {
        return $this->hasMany(KartuKeluarga::class, 'id_wilayah', 'id_wilayah');
    }
}

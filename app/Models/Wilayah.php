<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    use HasFactory;

    protected $table = 'wilayah';

    protected $primaryKey = 'id_wilayah';

    public $timestamps = true;

    protected $fillable = ['nama_jalan', 'nomor_rumah', 'blok', 'rt', 'rw'];

    public function kartuKeluarga(): HasMany
    {
        return $this->hasMany(KartuKeluarga::class, 'id_wilayah', 'id_wilayah');
    }

    public function penduduk(): HasMany
    {
        return $this->hasMany(Penduduk::class, 'id_wilayah', 'id_wilayah');
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LayananAdministrasi extends Model
{
    use HasFactory;

    protected $table = 'layanan_administrasi';

    protected $primaryKey = 'id_layanan';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'persyaratan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'persyaratan' => 'array',
        ];
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanLayanan::class, 'id_layanan', 'id_layanan');
    }
}

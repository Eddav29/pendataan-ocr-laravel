<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\KategoriPenghuni;
use App\Enums\RoleKk;
use App\Enums\StatusHunian;
use App\Enums\StatusPerkawinan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penduduk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'penduduk';

    protected $primaryKey = 'id_penduduk';

    public $timestamps = true;

    protected $fillable = [
        'nik', 'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin',
        'status_perkawinan', 'status_hunian', 'role_kk', 'kampus',
        'keterangan_kamar', 'id_kk', 'id_wilayah', 'golongan_darah',
        'kewarganegaraan', 'berlaku_sampai', 'nim', 'nomor_sim', 'golongan_sim',
        'jurusan', 'alamat_lengkap', 'alamat_kartu',
        'kategori_penghuni', 'program_studi', 'pekerjaan', 'organisasi_perusahaan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'jenis_kelamin' => JenisKelamin::class,
            'status_perkawinan' => StatusPerkawinan::class,
            'status_hunian' => StatusHunian::class,
            'role_kk' => RoleKk::class,
            'berlaku_sampai' => 'date',
            'kategori_penghuni' => KategoriPenghuni::class,
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id_penduduk', 'id_penduduk');
    }

    public function kartuKeluarga(): BelongsTo
    {
        return $this->belongsTo(KartuKeluarga::class, 'id_kk', 'id_kk')->withTrashed();
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah', 'id_wilayah');
    }
}

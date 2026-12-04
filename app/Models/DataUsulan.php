<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\KategoriPenghuni;
use App\Enums\RoleKk;
use App\Enums\StatusHunian;
use App\Enums\StatusPerkawinan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataUsulan extends Model
{
    protected $table = 'data_usulan';

    protected $primaryKey = 'id_pengajuan';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_pengajuan', 'nik', 'nama_lengkap_usulan', 'tempat_lahir_usulan',
        'tanggal_lahir_usulan', 'jenis_kelamin_usulan', 'status_perkawinan_usulan',
        'status_hunian', 'kampus_usulan', 'keterangan_kamar_usulan', 'kk_tujuan',
        'wilayah_usulan', 'role_kk_usulan', 'nomor_kk_usulan', 'golongan_darah',
        'kewarganegaraan', 'berlaku_sampai', 'nim', 'nomor_sim', 'golongan_sim',
        'jurusan', 'alamat_lengkap', 'alamat_kartu',
        'kategori_penghuni', 'program_studi', 'pekerjaan', 'organisasi_perusahaan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir_usulan' => 'date',
            'jenis_kelamin_usulan' => JenisKelamin::class,
            'status_perkawinan_usulan' => StatusPerkawinan::class,
            'status_hunian' => StatusHunian::class,
            'role_kk_usulan' => RoleKk::class,
            'berlaku_sampai' => 'date',
            'kategori_penghuni' => KategoriPenghuni::class,
        ];
    }

    /** @return BelongsTo<PengajuanPendataan, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanPendataan::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** @return BelongsTo<KartuKeluarga, $this> */
    public function kkTujuan(): BelongsTo
    {
        return $this->belongsTo(KartuKeluarga::class, 'kk_tujuan', 'id_kk');
    }

    /** @return BelongsTo<Wilayah, $this> */
    public function wilayahUsulan(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_usulan', 'id_wilayah')->withTrashed();
    }
}

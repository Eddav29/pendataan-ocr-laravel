<?php

declare(strict_types=1);

namespace App\Services\Pendataan;

use App\Models\DataUsulan;
use App\Models\PengajuanPendataan;

class DataUsulanService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function atributDari(array $data): array
    {
        return [
            'nik' => $data['nik'] ?? null,
            'nama_lengkap_usulan' => $data['nama_lengkap'] ?? null,
            'tempat_lahir_usulan' => $data['tempat_lahir'] ?? null,
            'tanggal_lahir_usulan' => $data['tanggal_lahir'] ?? null,
            'jenis_kelamin_usulan' => $data['jenis_kelamin'] ?? null,
            'status_perkawinan_usulan' => $data['status_perkawinan'] ?? null,
            'status_hunian' => $data['status_hunian'] ?? null,
            'kampus_usulan' => $data['kampus'] ?? null,
            'kategori_penghuni' => $data['kategori_penghuni'] ?? null,
            'program_studi' => $data['program_studi'] ?? null,
            'pekerjaan' => $data['pekerjaan'] ?? null,
            'organisasi_perusahaan' => $data['organisasi_perusahaan'] ?? null,
            'keterangan_kamar_usulan' => $data['keterangan_kamar'] ?? null,
            'kk_tujuan' => $data['kk_tujuan'] ?? null,
            'wilayah_usulan' => $data['wilayah_usulan'] ?? null,
            'role_kk_usulan' => $data['role_kk'] ?? null,
            'nomor_kk_usulan' => $data['nomor_kk'] ?? null,
            'golongan_darah' => $data['golongan_darah'] ?? null,
            'kewarganegaraan' => $data['kewarganegaraan'] ?? null,
            'berlaku_sampai' => $data['berlaku_sampai'] ?? null,
            'nim' => $data['nim'] ?? null,
            'nomor_sim' => $data['nomor_sim'] ?? null,
            'golongan_sim' => $data['golongan_sim'] ?? null,
            'jurusan' => $data['jurusan'] ?? null,
            'alamat_lengkap' => $data['alamat_lengkap'] ?? null,
            'alamat_kartu' => $data['alamat_kartu'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(PengajuanPendataan $pengajuan, array $data): DataUsulan
    {
        return DataUsulan::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            ...$this->atributDari($data),
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Enums\JenisKelamin;
use App\Enums\RoleKk;
use App\Enums\StatusHunian;
use App\Enums\StatusPerkawinan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;
use RuntimeException;

class PendudukSeeder extends Seeder
{
    public function run(): void
    {
        $wilayah = Wilayah::query()->orderBy('id_wilayah')->get();

        if ($wilayah->isEmpty()) {
            throw new RuntimeException('Wilayah harus dibuat sebelum PendudukSeeder dijalankan.');
        }

        for ($keluarga = 1; $keluarga <= 10; $keluarga++) {
            $alamat = $wilayah[($keluarga - 1) % $wilayah->count()];
            $kartuKeluarga = KartuKeluarga::query()->updateOrCreate(
                ['nomor_kk' => sprintf('999999999999%04d', $keluarga)],
                ['id_wilayah' => $alamat->id_wilayah],
            );

            for ($anggota = 1; $anggota <= 5; $anggota++) {
                $nomor = (($keluarga - 1) * 5) + $anggota;
                $jenisKelamin = $nomor % 2 === 0 ? JenisKelamin::Perempuan : JenisKelamin::LakiLaki;

                Penduduk::query()->updateOrCreate(
                    ['nik' => sprintf('8888888888%06d', $nomor)],
                    [
                        'nama_lengkap' => sprintf('Penduduk Seeder %02d', $nomor),
                        'tempat_lahir' => 'Kota Sintetis',
                        'tanggal_lahir' => now()->subYears(20 + ($nomor % 35))->subDays($nomor),
                        'jenis_kelamin' => $jenisKelamin,
                        'status_perkawinan' => $anggota === 1 ? StatusPerkawinan::Kawin : StatusPerkawinan::BelumKawin,
                        'status_hunian' => $anggota === 1 ? StatusHunian::Tetap : StatusHunian::Kos,
                        'role_kk' => $anggota === 1 ? RoleKk::KepalaKeluarga : RoleKk::Anggota,
                        'id_kk' => $kartuKeluarga->id_kk,
                        'id_wilayah' => $alamat->id_wilayah,
                        'kewarganegaraan' => 'WNI',
                        'golongan_darah' => ['A', 'B', 'AB', 'O'][$nomor % 4],
                    ],
                );
            }
        }
    }
}

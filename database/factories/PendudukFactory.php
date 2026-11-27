<?php

namespace Database\Factories;

use App\Enums\JenisKelamin;
use App\Enums\RoleKk;
use App\Enums\StatusHunian;
use App\Enums\StatusPerkawinan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Penduduk> */
class PendudukFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nik' => fake()->unique()->numerify('################'),
            'nama_lengkap' => fake()->name(),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->date(),
            'jenis_kelamin' => fake()->randomElement(JenisKelamin::cases()),
            'status_perkawinan' => fake()->randomElement(StatusPerkawinan::cases()),
            'status_hunian' => StatusHunian::Warga,
            'role_kk' => RoleKk::Anggota,
            'kampus' => null,
            'keterangan_kamar' => null,
            'id_kk' => KartuKeluarga::factory(),
            'id_wilayah' => null,
        ];
    }

    public function kepalaKeluarga(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_kk' => RoleKk::KepalaKeluarga,
        ]);
    }

    public function kontrakKos(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_hunian' => StatusHunian::Kos,
            'role_kk' => null,
            'id_kk' => null,
            'id_wilayah' => Wilayah::factory(),
        ]);
    }
}

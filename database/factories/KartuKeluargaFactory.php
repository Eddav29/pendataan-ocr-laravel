<?php

namespace Database\Factories;

use App\Models\KartuKeluarga;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KartuKeluarga> */
class KartuKeluargaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nomor_kk' => fake()->unique()->numerify('################'),
            'id_wilayah' => Wilayah::factory(),
        ];
    }
}

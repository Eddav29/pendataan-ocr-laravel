<?php

namespace Database\Factories;

use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Wilayah> */
class WilayahFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_jalan' => fake()->unique()->streetName(),
            'nomor_rumah' => (string) fake()->numberBetween(1, 999),
            'blok' => fake()->randomElement(['A', 'B', 'C']),
            'rt' => '07',
            'rw' => '06',
        ];
    }
}

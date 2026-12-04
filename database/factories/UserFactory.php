<?php

namespace Database\Factories;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => 'password',
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'session_version' => 0,
            'id_penduduk' => null,
        ];
    }

    public function ketuaRt(): static
    {
        return $this->state(fn (array $attributes) => ['role_user' => RoleUser::KetuaRT]);
    }

    public function sekretaris(): static
    {
        return $this->state(fn (array $attributes) => ['role_user' => RoleUser::Sekretaris]);
    }

    public function menungguVerifikasi(): static
    {
        return $this->state(fn (array $attributes) => ['status_aktif' => StatusAkun::MenungguVerifikasiEmail]);
    }

    public function menungguPersetujuan(): static
    {
        return $this->state(fn (array $attributes) => ['status_aktif' => StatusAkun::MenungguPersetujuan]);
    }
}

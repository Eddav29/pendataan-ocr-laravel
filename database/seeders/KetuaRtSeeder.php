<?php

namespace Database\Seeders;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Seeder;

class KetuaRtSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('pendataan.admin_email');
        $password = config('pendataan.admin_password_awal');

        if (! is_string($email) || trim($email) === '' || ! is_string($password) || $password === '') {
            throw new \RuntimeException('ADMIN_EMAIL dan ADMIN_PASSWORD_AWAL wajib diisi.');
        }

        User::firstOrCreate(
            ['email' => $email],
            [
                'nama' => 'Ketua RT 07',
                'password_hash' => $password,
                'role_user' => RoleUser::KetuaRT,
                'status_aktif' => StatusAkun::Aktif,
                'id_penduduk' => null,
            ],
        );

        // TODO: Kebijakan wajib ganti kata sandi saat login pertama belum ditentukan.
    }
}

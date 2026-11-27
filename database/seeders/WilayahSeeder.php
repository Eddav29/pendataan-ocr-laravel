<?php

namespace Database\Seeders;

use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    public function run(): void
    {
        // Data sementara. Ganti dengan daftar alamat nyata dari RT (TDD §5.3).
        for ($i = 1; $i <= 6; $i++) {
            Wilayah::updateOrCreate(
                [
                    'nama_jalan' => "Jl. Contoh {$i}",
                    'nomor_rumah' => (string) $i,
                    'blok' => 'A',
                    'rt' => '07',
                    'rw' => '06',
                ],
            );
        }
    }
}

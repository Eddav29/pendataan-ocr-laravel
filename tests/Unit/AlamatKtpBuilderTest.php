<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\AlamatKtpBuilder;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AlamatKtpBuilderTest extends TestCase
{
    #[Test]
    public function it_builds_a_complete_ktp_address(): void
    {
        self::assertSame(
            'Jl. Melati No. 10, RT 003/RW 006, Kelurahan Jatimulyo, Kecamatan Lowokwaru, Kota Malang, Provinsi Jawa Timur',
            AlamatKtpBuilder::susun([
                'alamat' => 'Jl. Melati No. 10',
                'rt' => '003',
                'rw' => '006',
                'kelurahan_desa' => 'Jatimulyo',
                'kecamatan' => 'Lowokwaru',
                'kabupaten_kota' => 'Malang',
                'provinsi' => 'Jawa Timur',
            ]),
        );
    }

    #[Test]
    public function it_omits_empty_fields_and_normalizes_rt_rw(): void
    {
        self::assertSame(
            'Jl. Mawar, RT 003/RW 008, Kecamatan Blimbing',
            AlamatKtpBuilder::susun([
                'alamat' => 'Jl. Mawar',
                'rt' => 'RT 3',
                'rw' => 'RW 8',
                'kelurahan_desa' => null,
                'kecamatan' => 'Blimbing',
                'kabupaten_kota' => '',
                'provinsi' => '',
            ]),
        );
    }

    #[Test]
    public function it_accepts_manual_source_and_parses_rt_rw(): void
    {
        self::assertSame(
            'Jl. Kenanga, RT 001/RW 002, Desa Sukun',
            AlamatKtpBuilder::susun([
                'alamat_ktp_sumber' => 'Jl. Kenanga',
                'rt_rw' => '001/002',
                'kelurahan_desa' => 'Desa Sukun',
            ]),
        );
    }
}

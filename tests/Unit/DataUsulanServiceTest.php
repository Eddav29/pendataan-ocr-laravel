<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Pendataan\DataUsulanService;
use PHPUnit\Framework\TestCase;

class DataUsulanServiceTest extends TestCase
{
    public function test_it_builds_one_canonical_data_usulan_payload_for_all_document_fields(): void
    {
        $payload = app(DataUsulanService::class)->atributDari([
            'nik' => '1234567890123456',
            'nama_lengkap' => 'Warga Sintetis',
            'tempat_lahir' => 'Kota Sintetis',
            'tanggal_lahir' => '2000-01-02',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Belum Kawin',
            'status_hunian' => 'Kontrak',
            'kampus' => 'Kampus Sintetis',
            'kategori_penghuni' => 'Pekerja',
            'program_studi' => 'Program Sintetis',
            'pekerjaan' => 'Pekerjaan Sintetis',
            'organisasi_perusahaan' => 'Organisasi Sintetis',
            'keterangan_kamar' => 'Kamar Sintetis',
            'kk_tujuan' => 7,
            'wilayah_usulan' => 8,
            'role_kk' => 'Anggota',
            'nomor_kk' => '1234567890123456',
            'golongan_darah' => 'O',
            'kewarganegaraan' => 'WNI',
            'berlaku_sampai' => '2030-01-02',
            'nim' => 'NIM-SINTETIS',
            'nomor_sim' => 'SIM-SINTETIS',
            'golongan_sim' => 'A',
            'jurusan' => 'Jurusan Sintetis',
            'alamat_lengkap' => 'Alamat Sintetis',
            'alamat_kartu' => 'Alamat Kartu Sintetis',
        ]);

        self::assertSame('Warga Sintetis', $payload['nama_lengkap_usulan']);
        self::assertSame('Kampus Sintetis', $payload['kampus_usulan']);
        self::assertSame('SIM-SINTETIS', $payload['nomor_sim']);
        self::assertSame('Alamat Kartu Sintetis', $payload['alamat_kartu']);
        self::assertSame(7, $payload['kk_tujuan']);
        self::assertSame(8, $payload['wilayah_usulan']);
    }
}

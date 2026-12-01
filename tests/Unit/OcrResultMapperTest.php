<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\JenisDokumen;
use App\Services\Ocr\HasilOcr;
use App\Services\Ocr\OcrResultMapper;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OcrResultMapperTest extends TestCase
{
    #[Test]
    public function it_maps_only_fields_allowed_for_each_document_type(): void
    {
        $fields = [
            'nik' => ['value' => '35.0712-3456789012', 'confidence' => 0.60],
            'nama_lengkap' => ['value' => '  NAMA   CONTOH  ', 'confidence' => 0.59],
            'tempat_lahir' => ['value' => ' MALANG ', 'confidence' => 0.90],
            'tanggal_lahir' => ['value' => '1999-01-31', 'confidence' => 0.90],
            'jenis_kelamin' => ['value' => ' p ', 'confidence' => 0.90],
            'status_perkawinan' => ['value' => 'BELUM KAWIN', 'confidence' => 0.90],
            'golongan_darah' => ['value' => 'A', 'confidence' => 0.90],
            'kewarganegaraan' => ['value' => 'WNI', 'confidence' => 0.90],
            'kampus' => ['value' => ' KAMPUS UJI ', 'confidence' => 0.90],
            'nomor_dokumen' => ['value' => ' NOMOR-123 ', 'confidence' => 0.90],
            'nomor_kk' => ['value' => '9999999999999999', 'confidence' => 1.0],
            'alamat' => ['value' => 'JALAN RAHASIA', 'confidence' => 1.0],
            'rt_rw' => ['value' => '001/002', 'confidence' => 1.0],
        ];
        $mapper = app(OcrResultMapper::class);

        $ktp = $mapper->petakan($this->hasil(JenisDokumen::KTP, $fields));
        self::assertSame('3507123456789012', $ktp->nilai['nik']);
        self::assertSame('NAMA CONTOH', $ktp->nilai['nama_lengkap']);
        self::assertSame('Perempuan', $ktp->nilai['jenis_kelamin']);
        self::assertSame('Belum Kawin', $ktp->nilai['status_perkawinan']);
        self::assertSame('A', $ktp->nilai['golongan_darah'] ?? null);
        self::assertSame('NOMOR-123', $ktp->nomorDokumen);
        self::assertContains('nama_lengkap', $ktp->periksaKembali);
        self::assertNotContains('nik', $ktp->periksaKembali);
        self::assertArrayNotHasKey('alamat', $ktp->nilai);
        self::assertSame(
            'JALAN RAHASIA, RT 001/RW 002',
            $ktp->nilai['alamat_ktp'],
        );
        self::assertSame('WNI', $ktp->nilai['kewarganegaraan']);
        self::assertArrayNotHasKey('nomor_kk', $ktp->nilai);

        $sim = $mapper->petakan($this->hasil(JenisDokumen::SIM, $fields));
        self::assertArrayNotHasKey('nik', $sim->nilai);
        self::assertArrayNotHasKey('status_perkawinan', $sim->nilai);
        self::assertArrayNotHasKey('kampus', $sim->nilai);

        $ktm = $mapper->petakan($this->hasil(JenisDokumen::KTM, $fields));
        self::assertArrayNotHasKey('nik', $ktm->nilai);
        self::assertSame('KAMPUS UJI', $ktm->nilai['kampus']);
        self::assertArrayNotHasKey('tempat_lahir', $ktm->nilai);
    }

    #[Test]
    public function it_marks_invalid_or_missing_values_empty_and_validates_dates_strictly(): void
    {
        $fields = [
            'nik' => ['value' => '123456789012345', 'confidence' => 0.60],
            'nama_lengkap' => ['value' => '   ', 'confidence' => 0.60],
            'tanggal_lahir' => ['value' => '2025-02-30', 'confidence' => 0.60],
            'jenis_kelamin' => ['value' => 'lainnya', 'confidence' => 0.60],
            'status_perkawinan' => ['value' => 'tidak diketahui', 'confidence' => 0.60],
            'nomor_dokumen' => ['value' => str_repeat('x', 51), 'confidence' => 0.60],
        ];
        $hasil = app(OcrResultMapper::class)->petakan(
            $this->hasil(JenisDokumen::KTP, $fields, ['tempat_lahir']),
        );

        self::assertNull($hasil->nilai['nik']);
        self::assertNull($hasil->nilai['nama_lengkap']);
        self::assertNull($hasil->nilai['tanggal_lahir']);
        self::assertNull($hasil->nilai['jenis_kelamin']);
        self::assertNull($hasil->nilai['status_perkawinan']);
        self::assertNull($hasil->nomorDokumen);
        self::assertContains('tempat_lahir', $hasil->kosong);
        self::assertContains('nik', $hasil->kosong);
        self::assertContains('nomor_dokumen', $hasil->kosong);
    }

    #[Test]
    public function it_maps_document_specific_numbers_and_student_fields(): void
    {
        $mapper = app(OcrResultMapper::class);

        $sim = $mapper->petakan($this->hasil(JenisDokumen::SIM, [
            'nomor_dokumen' => ['value' => '123456789', 'confidence' => 0.9],
            'nama_lengkap' => ['value' => 'Pekerja Contoh', 'confidence' => 0.9],
        ]));
        self::assertSame('123456789', $sim->nilai['nomor_sim']);

        $ktm = $mapper->petakan($this->hasil(JenisDokumen::KTM, [
            'nomor_dokumen' => ['value' => '2341760091', 'confidence' => 0.9],
            'nama_lengkap' => ['value' => 'Mahasiswa Polinema', 'confidence' => 0.9],
            'kampus' => ['value' => 'Politeknik Negeri Malang', 'confidence' => 0.9],
            'jurusan' => ['value' => 'Teknik Informatika', 'confidence' => 0.9],
        ]));
        self::assertSame('2341760091', $ktm->nilai['nim']);
        self::assertSame('Teknik Informatika', $ktm->nilai['jurusan']);
        self::assertSame('Politeknik Negeri Malang', $ktm->nilai['kampus']);
    }

    #[Test]
    public function it_rejects_future_and_pre_1900_birth_dates(): void
    {
        $tanggalMasaDepan = now('Asia/Jakarta')->addDay()->format('Y-m-d');

        foreach ([$tanggalMasaDepan, '1899-12-31'] as $tanggal) {
            $hasil = app(OcrResultMapper::class)->petakan(
                $this->hasil(JenisDokumen::KTP, [
                    'tanggal_lahir' => ['value' => $tanggal, 'confidence' => 0.9],
                ]),
            );

            self::assertNull($hasil->nilai['tanggal_lahir']);
        }
    }

    /**
     * @param  array<string, array{value: ?string, confidence: float}>  $fields
     * @param  list<string>  $missing
     */
    private function hasil(
        JenisDokumen $jenis,
        array $fields,
        array $missing = [],
    ): HasilOcr {
        return new HasilOcr('ok', 'request-test', $jenis, true, [], $fields, $missing, 12);
    }
}

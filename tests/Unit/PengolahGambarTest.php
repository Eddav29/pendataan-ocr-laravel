<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\AturanBisnisException;
use App\Services\Berkas\PengolahGambar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\GambarUji;
use Tests\TestCase;

class PengolahGambarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('identitas');
    }

    #[Test]
    public function it_accepts_jpeg_png_and_webp_based_on_file_contents(): void
    {
        foreach (['jpeg', 'png', 'webp'] as $format) {
            $upload = UploadedFile::fake()->createWithContent(
                'dokumen.jpg',
                GambarUji::gambar($format),
            );

            $hasil = app(PengolahGambar::class)->olah($upload);

            self::assertSame("\xFF\xD8\xFF", substr($hasil->isiJpeg, 0, 3));
            self::assertSame('image/jpeg', getimagesizefromstring($hasil->isiJpeg)['mime']);
        }
    }

    #[Test]
    public function it_rejects_non_image_payloads_even_when_named_jpg(): void
    {
        $payloads = [
            'gif' => GambarUji::gambar('gif'),
            'bmp' => GambarUji::gambar('bmp'),
            'svg' => '<svg xmlns="http://www.w3.org/2000/svg"></svg>',
            'pdf' => "%PDF-1.4\n%%EOF",
            'text' => 'dokumen bukan gambar',
            'php' => '<?php echo "bukan gambar";',
        ];

        foreach ($payloads as $payload) {
            $upload = UploadedFile::fake()->createWithContent('palsu.jpg', $payload);

            try {
                app(PengolahGambar::class)->olah($upload);
                self::fail('Payload bukan gambar harus ditolak.');
            } catch (AturanBisnisException $exception) {
                self::assertSame('tipe_tidak_didukung', $exception->kode);
            }
        }
    }

    #[Test]
    public function it_observes_the_input_size_boundary_and_minimum_dimensions(): void
    {
        config(['ocr.max_upload_bytes' => 512 * 1024]);
        $jpeg = GambarUji::jpeg();
        $tepatBatas = str_pad($jpeg, 512 * 1024, "\x00");
        $hasil = app(PengolahGambar::class)->olah(
            UploadedFile::fake()->createWithContent('tepat.jpg', $tepatBatas),
        );

        self::assertLessThanOrEqual(512 * 1024, $hasil->ukuran);

        try {
            app(PengolahGambar::class)->olah(
                UploadedFile::fake()->createWithContent('lebih.jpg', $tepatBatas."\x00"),
            );
            self::fail('Satu byte di atas batas harus ditolak.');
        } catch (AturanBisnisException $exception) {
            self::assertSame('berkas_terlalu_besar', $exception->kode);
        }
    }

    #[Test]
    public function it_rejects_images_below_minimum_dimensions_and_pixel_limit(): void
    {
        foreach ([[799, 500], [800, 499]] as [$lebar, $tinggi]) {
            try {
                app(PengolahGambar::class)->olah(
                    UploadedFile::fake()->createWithContent('kecil.jpg', GambarUji::jpeg($lebar, $tinggi)),
                );
                self::fail('Dimensi terlalu kecil harus ditolak.');
            } catch (AturanBisnisException $exception) {
                self::assertSame('dimensi_terlalu_kecil', $exception->kode);
            }
        }

        config(['ocr.max_pixels' => 1_000_000]);

        try {
            app(PengolahGambar::class)->olah(
                UploadedFile::fake()->createWithContent('besar.jpg', GambarUji::jpeg(1080, 1000)),
            );
            self::fail('Batas piksel harus menolak gambar sebelum dekode.');
        } catch (AturanBisnisException $exception) {
            self::assertSame('piksel_melebihi_batas', $exception->kode);
        }
    }

    #[Test]
    public function it_accepts_portrait_images_and_checks_minimum_dimensions_after_exif_rotation(): void
    {
        $portrait = app(PengolahGambar::class)->olah(
            UploadedFile::fake()->createWithContent('potret.jpg', GambarUji::jpeg(500, 800)),
        );
        self::assertSame(500, $portrait->lebar);
        self::assertSame(800, $portrait->tinggi);

        $validRotated = app(PengolahGambar::class)->olah(
            UploadedFile::fake()->createWithContent('rotasi-valid.jpg', GambarUji::jpeg(800, 500, 6)),
        );
        self::assertSame(500, $validRotated->lebar);
        self::assertSame(800, $validRotated->tinggi);

        try {
            app(PengolahGambar::class)->olah(
                UploadedFile::fake()->createWithContent('rotasi-kecil.jpg', GambarUji::jpeg(1000, 400, 6)),
            );
            self::fail('Sisi pendek di bawah batas setelah rotasi harus ditolak.');
        } catch (AturanBisnisException $exception) {
            self::assertSame('dimensi_terlalu_kecil', $exception->kode);
        }
    }

    #[Test]
    public function it_rejects_truncated_jpegs_as_corrupt_and_strips_exif_from_normalized_jpegs(): void
    {
        $jpegBerorientasi = GambarUji::jpeg(800, 500, 6);
        $hasil = app(PengolahGambar::class)->olah(
            UploadedFile::fake()->createWithContent('berorientasi.jpg', $jpegBerorientasi),
        );
        self::assertStringNotContainsString("\xFF\xE1", $hasil->isiJpeg);
        self::assertSame('image/jpeg', getimagesizefromstring($hasil->isiJpeg)['mime']);

        try {
            app(PengolahGambar::class)->olah(
                UploadedFile::fake()->createWithContent('terpotong.jpg', substr(GambarUji::jpeg(), 0, 300)),
            );
            self::fail('JPEG yang terpotong harus ditolak.');
        } catch (AturanBisnisException $exception) {
            self::assertSame('gambar_rusak', $exception->kode);
        }
    }

    #[Test]
    public function it_applies_all_exif_orientations_to_pixels_and_dimensions(): void
    {
        $titik = [
            1 => [[40, 40], [760, 40]],
            2 => [[760, 40], [40, 40]],
            3 => [[760, 460], [40, 460]],
            4 => [[40, 460], [760, 460]],
            5 => [[40, 40], [40, 760]],
            6 => [[459, 40], [459, 760]],
            7 => [[459, 760], [459, 40]],
            8 => [[40, 760], [40, 40]],
        ];

        foreach ($titik as $orientasi => [$titikMerah, $titikHijau]) {
            $hasil = app(PengolahGambar::class)->olah(
                UploadedFile::fake()->createWithContent(
                    'orientasi.jpg',
                    GambarUji::jpeg(800, 500, $orientasi),
                ),
            );
            $gambar = imagecreatefromstring($hasil->isiJpeg);

            self::assertSame($orientasi >= 5 ? 500 : 800, $hasil->lebar, "Orientation {$orientasi} width");
            self::assertSame($orientasi >= 5 ? 800 : 500, $hasil->tinggi, "Orientation {$orientasi} height");
            self::assertTrue($this->merahDi($gambar, ...$titikMerah), "Orientation {$orientasi} red marker");
            self::assertTrue($this->hijauDi($gambar, ...$titikHijau), "Orientation {$orientasi} green marker");
            imagedestroy($gambar);
        }
    }

    #[Test]
    public function it_flattens_transparency_and_discards_exif_metadata_when_reencoding(): void
    {
        $hasil = app(PengolahGambar::class)->olah(
            UploadedFile::fake()->createWithContent('transparan.png', GambarUji::pngTransparan()),
        );
        $gambar = imagecreatefromstring($hasil->isiJpeg);
        $pikselPutih = imagecolorat($gambar, 400, 250);
        $rgb = imagecolorsforindex($gambar, $pikselPutih);

        self::assertGreaterThan(240, $rgb['red']);
        self::assertGreaterThan(240, $rgb['green']);
        self::assertGreaterThan(240, $rgb['blue']);
        self::assertStringNotContainsString("\xFF\xE1", $hasil->isiJpeg);
        self::assertStringNotContainsString("\xFF\xED", $hasil->isiJpeg);
        imagedestroy($gambar);
    }

    #[Test]
    public function it_stores_only_randomized_temporary_names_and_removes_them_safely(): void
    {
        $pengolah = app(PengolahGambar::class);
        $gambar = $pengolah->olah(
            UploadedFile::fake()->createWithContent('nama-asli.jpg', GambarUji::jpeg()),
        );

        $pertama = $pengolah->simpanSementara($gambar);
        $kedua = $pengolah->simpanSementara($gambar);

        self::assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $pertama);
        self::assertNotSame($pertama, $kedua);
        Storage::disk('identitas')->assertExists("tmp/{$pertama}.jpg");
        Storage::disk('identitas')->assertMissing('tmp/nama-asli.jpg');
        $pengolah->hapusSementara($pertama);
        $pengolah->hapusSementara(null);
        $pengolah->hapusSementara(str_repeat('a', 32));
        Storage::disk('identitas')->assertMissing("tmp/{$pertama}.jpg");
    }

    private function merahDi(\GdImage $gambar, int $x, int $y): bool
    {
        $warna = imagecolorsforindex($gambar, imagecolorat($gambar, $x, $y));

        return $warna['red'] > 170 && $warna['red'] > $warna['green'] * 2;
    }

    private function hijauDi(\GdImage $gambar, int $x, int $y): bool
    {
        $warna = imagecolorsforindex($gambar, imagecolorat($gambar, $x, $y));

        return $warna['green'] > 150 && $warna['green'] > $warna['red'] * 2;
    }
}

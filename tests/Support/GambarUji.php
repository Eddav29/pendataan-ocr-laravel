<?php

declare(strict_types=1);

namespace Tests\Support;

final class GambarUji
{
    public static function jpeg(
        int $lebar = 800,
        int $tinggi = 500,
        int $orientasi = 1,
    ): string {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        $putih = imagecolorallocate($gambar, 255, 255, 255);
        $merah = imagecolorallocate($gambar, 245, 20, 20);
        $hijau = imagecolorallocate($gambar, 20, 220, 20);

        imagefill($gambar, 0, 0, $putih);
        imagefilledrectangle($gambar, 0, 0, 79, 79, $merah);
        imagefilledrectangle($gambar, $lebar - 80, 0, $lebar - 1, 79, $hijau);
        ob_start();
        imagejpeg($gambar, null, 100);
        $jpeg = (string) ob_get_clean();
        imagedestroy($gambar);

        return self::sisipkanOrientasi($jpeg, $orientasi);
    }

    public static function gambar(string $format, int $lebar = 800, int $tinggi = 500): string
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        $putih = imagecolorallocate($gambar, 255, 255, 255);
        $merah = imagecolorallocate($gambar, 230, 20, 20);
        imagefill($gambar, 0, 0, $putih);
        imagefilledrectangle($gambar, 0, 0, 99, 99, $merah);

        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($gambar, null, 90),
            'png' => imagepng($gambar),
            'webp' => imagewebp($gambar, null, 90),
            'gif' => imagegif($gambar),
            'bmp' => imagebmp($gambar),
            default => false,
        };
        $hasil = (string) ob_get_clean();
        imagedestroy($gambar);

        return $hasil;
    }

    public static function pngTransparan(int $lebar = 800, int $tinggi = 500): string
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagealphablending($gambar, false);
        imagesavealpha($gambar, true);
        $transparan = imagecolorallocatealpha($gambar, 0, 0, 0, 127);
        $merah = imagecolorallocatealpha($gambar, 255, 0, 0, 0);
        imagefill($gambar, 0, 0, $transparan);
        imagefilledrectangle($gambar, 0, 0, 99, 99, $merah);
        ob_start();
        imagepng($gambar);
        $hasil = (string) ob_get_clean();
        imagedestroy($gambar);

        return $hasil;
    }

    private static function sisipkanOrientasi(string $jpeg, int $orientasi): string
    {
        $tiff = "II\x2A\x00\x08\x00\x00\x00";
        $tiff .= "\x01\x00";
        $tiff .= "\x12\x01\x03\x00\x01\x00\x00\x00";
        $tiff .= pack('v', $orientasi)."\x00\x00";
        $tiff .= "\x00\x00\x00\x00";
        $payload = "Exif\x00\x00".$tiff;
        $segmen = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

        return substr($jpeg, 0, 2).$segmen.substr($jpeg, 2);
    }
}

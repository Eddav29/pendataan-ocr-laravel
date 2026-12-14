<?php

declare(strict_types=1);

namespace App\Services\Berkas;

use App\Exceptions\AturanBisnisException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PengolahGambar
{
    public function olah(UploadedFile $berkas): GambarTernormalisasi
    {
        $ukuranAsli = $berkas->getSize();
        $batasUkuran = (int) config('ocr.max_upload_bytes');

        if ($ukuranAsli === false) {
            $this->tolak('gambar_rusak');
        }

        if ($ukuranAsli > $batasUkuran) {
            $this->tolak('berkas_terlalu_besar');
        }

        $isi = @file_get_contents($berkas->getRealPath());

        if (! is_string($isi)) {
            $this->tolak('gambar_rusak');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $tipe = $finfo->buffer($isi);

        if (! is_string($tipe) || ! in_array($tipe, (array) config('ocr.tipe_diizinkan', []), true)) {
            $this->tolak('tipe_tidak_didukung');
        }

        $info = @getimagesizefromstring($isi);

        if (! is_array($info)) {
            $this->tolak('gambar_rusak');
        }

        $lebar = (int) $info[0];
        $tinggi = (int) $info[1];
        $batasPiksel = (int) config('ocr.max_pixels');

        if ($lebar < 1 || $tinggi < 1 || $lebar > intdiv($batasPiksel, $tinggi)) {
            $this->tolak('piksel_melebihi_batas');
        }

        try {
            $gambar = @imagecreatefromstring($isi);
        } catch (Throwable) {
            $gambar = false;
        }

        if (! $gambar instanceof \GdImage) {
            $this->tolak('gambar_rusak');
        }

        try {
            if ($tipe === 'image/jpeg') {
                $this->terapkanOrientasi($gambar, $berkas->getRealPath());
            }

            $lebar = imagesx($gambar);
            $tinggi = imagesy($gambar);

            if (
                max($lebar, $tinggi) < (int) config('ocr.min_long_side')
                || min($lebar, $tinggi) < (int) config('ocr.min_short_side')
            ) {
                $this->tolak('dimensi_terlalu_kecil');
            }

            if ($tipe === 'image/png' || $tipe === 'image/webp') {
                $gambar = $this->ratakanAlfa($gambar);
            }

            $isiJpeg = $this->encodeJpeg($gambar);
            $ukuranJpeg = strlen($isiJpeg);

            if ($ukuranJpeg > $batasUkuran) {
                $this->tolak('berkas_terlalu_besar');
            }

            return new GambarTernormalisasi($isiJpeg, $lebar, $tinggi, $ukuranJpeg);
        } finally {
            imagedestroy($gambar);
        }
    }

    public function simpanSementara(GambarTernormalisasi $gambar): string
    {
        $token = bin2hex(random_bytes(16));
        $berhasil = Storage::disk('identitas')->put("tmp/{$token}.jpg", $gambar->isiJpeg);

        if (! $berhasil) {
            throw new \RuntimeException('Gagal menyimpan berkas OCR sementara.');
        }

        return $token;
    }

    public function hapusSementara(?string $token): void
    {
        if ($token === null || preg_match('/\A[a-f0-9]{32}\z/', $token) !== 1) {
            return;
        }

        Storage::disk('identitas')->delete("tmp/{$token}.jpg");
    }

    private function terapkanOrientasi(\GdImage &$gambar, string|false $jalur): void
    {
        if (! function_exists('exif_read_data') || ! is_string($jalur)) {
            return;
        }

        try {
            $metadata = @exif_read_data($jalur, 'IFD0', true, false);
        } catch (Throwable) {
            return;
        }

        $orientasi = is_array($metadata)
            ? (int) ($metadata['IFD0']['Orientation'] ?? $metadata['Orientation'] ?? 1)
            : 1;

        match ($orientasi) {
            2 => $this->balik($gambar, IMG_FLIP_HORIZONTAL),
            3 => $this->putar($gambar, 180),
            4 => $this->balik($gambar, IMG_FLIP_VERTICAL),
            5 => $this->balikLaluPutar($gambar, IMG_FLIP_HORIZONTAL, 90),
            6 => $this->putar($gambar, -90),
            7 => $this->balikLaluPutar($gambar, IMG_FLIP_HORIZONTAL, -90),
            8 => $this->putar($gambar, 90),
            default => null,
        };
    }

    private function balik(\GdImage $gambar, int $mode): void
    {
        if (! @imageflip($gambar, $mode)) {
            $this->tolak('gambar_rusak');
        }
    }

    private function balikLaluPutar(\GdImage &$gambar, int $mode, int $sudut): void
    {
        $this->balik($gambar, $mode);
        $this->putar($gambar, $sudut);
    }

    private function putar(\GdImage &$gambar, int $sudut): void
    {
        $hasilPutar = @imagerotate($gambar, $sudut, 0);

        if (! $hasilPutar instanceof \GdImage) {
            $this->tolak('gambar_rusak');
        }

        imagedestroy($gambar);
        $gambar = $hasilPutar;
    }

    private function ratakanAlfa(\GdImage $gambar): \GdImage
    {
        $latar = imagecreatetruecolor(imagesx($gambar), imagesy($gambar));

        if (! $latar instanceof \GdImage) {
            $this->tolak('gambar_rusak');
        }

        $putih = imagecolorallocate($latar, 255, 255, 255);
        if ($putih === false) {
            imagedestroy($latar);
            $this->tolak('gambar_rusak');
        }

        imagefill($latar, 0, 0, $putih);
        imagealphablending($latar, true);

        if (! imagecopy($latar, $gambar, 0, 0, 0, 0, imagesx($gambar), imagesy($gambar))) {
            imagedestroy($latar);
            $this->tolak('gambar_rusak');
        }

        imagedestroy($gambar);

        return $latar;
    }

    private function encodeJpeg(\GdImage $gambar): string
    {
        $kualitasAwal = max(0, min(100, (int) config('ocr.jpeg_quality', 85)));
        $kualitas = array_values(array_unique([$kualitasAwal, 75, 65]));

        foreach ($kualitas as $nilaiKualitas) {
            ob_start();
            $berhasil = @imagejpeg($gambar, null, $nilaiKualitas);
            $hasil = ob_get_clean();

            if (! $berhasil || ! is_string($hasil)) {
                $this->tolak('gambar_rusak');
            }

            if (strlen($hasil) <= (int) config('ocr.max_upload_bytes')) {
                return $hasil;
            }
        }

        $this->tolak('berkas_terlalu_besar');
    }

    private function tolak(string $kode): never
    {
        throw new AturanBisnisException(
            (string) __("pendataan.ocr.{$kode}"),
            $kode,
        );
    }
}

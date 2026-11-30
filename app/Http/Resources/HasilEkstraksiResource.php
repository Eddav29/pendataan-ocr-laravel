<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\Ocr\HasilEkstraksi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin HasilEkstraksi */
class HasilEkstraksiResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array{
     *     status: string,
     *     jenis_dokumen: string,
     *     saran: \stdClass,
     *     periksa_kembali: list<string>,
     *     kosong: list<string>,
     *     alasan_kualitas: list<string>,
     *     gambar_tersimpan: bool,
     *     pesan: string
     * }
     */
    public function toArray(Request $request): array
    {
        /** @var HasilEkstraksi $hasil */
        $hasil = $this->resource;

        return [
            'status' => $hasil->status->value,
            'jenis_dokumen' => $hasil->jenisDokumen->value,
            'saran' => (object) $hasil->saran,
            'periksa_kembali' => $hasil->periksaKembali,
            'kosong' => $hasil->kosong,
            'alasan_kualitas' => $hasil->alasanKualitas,
            'gambar_tersimpan' => $hasil->gambarTersimpan,
            'pesan' => $hasil->pesan,
        ];
    }
}

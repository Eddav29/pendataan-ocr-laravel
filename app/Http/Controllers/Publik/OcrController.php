<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publik;

use App\Enums\JenisDokumen;
use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Publik\EkstrakOcrRequest;
use App\Http\Resources\HasilEkstraksiResource;
use App\Services\Ocr\OcrService;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

#[Group('OCR')]
class OcrController extends Controller
{
    #[Endpoint(
        title: 'Ekstrak data dokumen identitas (FR-OCR-001 sampai 015)',
        description: 'Menghasilkan saran isian dari foto KTP, SIM, atau KTM. Saran OCR harus diperiksa kembali oleh pemohon.',
    )]
    #[Response(
        status: 200,
        description: 'Ekstraksi berhasil, kualitas foto buruk, atau layanan OCR menggunakan mode manual.',
        type: 'array{status: "ok"|"quality_failed"|"manual", jenis_dokumen: string, saran: array<string, string|null>, periksa_kembali: list<string>, kosong: list<string>, alasan_kualitas: list<string>, gambar_tersimpan: bool, pesan: string}',
    )]
    #[Response(status: 413, description: 'Unggahan melebihi batas konfigurasi server.')]
    #[Response(status: 419, description: 'Token CSRF tidak valid atau kedaluwarsa.')]
    #[Response(status: 422, description: 'Input tidak valid atau layanan menolak foto.')]
    #[Response(status: 429, description: 'Batas permintaan OCR tercapai.')]
    public function ekstrak(
        EkstrakOcrRequest $request,
        OcrService $ocrService,
    ): JsonResponse {
        $foto = $request->file('foto');

        if (! $foto instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'foto' => (string) __('pendataan.ocr.validasi.foto_required'),
            ]);
        }

        try {
            $hasil = $ocrService->proses(
                $foto,
                JenisDokumen::from((string) $request->validated('jenis_dokumen')),
            );
        } catch (AturanBisnisException $exception) {
            throw ValidationException::withMessages([
                'foto' => $exception->getMessage(),
            ]);
        }

        return (new HasilEkstraksiResource($hasil))
            ->response()
            ->header('Cache-Control', 'no-store');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Http\Controllers\Controller;
use App\Services\Laporan\LaporanRtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request, LaporanRtService $laporanService): View
    {
        $validated = $request->validate([
            'mulai' => ['nullable', 'date'],
            'akhir' => ['nullable', 'date', 'after_or_equal:mulai'],
        ]);

        return view('ketua-rt.laporan.index', [
            'laporan' => $laporanService->ringkas(
                $validated['mulai'] ?? null,
                $validated['akhir'] ?? null,
            ),
            'filter' => $validated,
        ]);
    }

    public function exportCsv(Request $request, LaporanRtService $laporanService): StreamedResponse
    {
        $validated = $request->validate([
            'mulai' => ['nullable', 'date'],
            'akhir' => ['nullable', 'date', 'after_or_equal:mulai'],
        ]);

        $laporan = $laporanService->ringkas(
            $validated['mulai'] ?? null,
            $validated['akhir'] ?? null,
        );

        return Response::streamDownload(function () use ($laporan): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Metrik', 'Nilai']);
            fputcsv($handle, ['Periode Mulai', $laporan['periode']['mulai']]);
            fputcsv($handle, ['Periode Akhir', $laporan['periode']['akhir']]);
            fputcsv($handle, ['Total Penduduk', $laporan['penduduk']['total']]);
            fputcsv($handle, ['Total KK', $laporan['kk']['total']]);
            fputcsv($handle, ['Anggota KK', $laporan['kk']['anggota']]);

            foreach ($laporan['status_pendataan'] as $status => $total) {
                fputcsv($handle, ['Pengajuan Pendataan '.$status, $total]);
            }
            foreach ($laporan['status_layanan'] as $status => $total) {
                fputcsv($handle, ['Pengajuan Layanan '.$status, $total]);
            }

            fclose($handle);
        }, 'laporan-rt-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\PengajuanPendataan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SesiKoreksi
{
    public function handle(Request $request, Closure $next): Response
    {
        $idPengajuanSesi = $request->session()->get('koreksi_pengajuan_id');

        if ($idPengajuanSesi === null) {
            abort(403);
        }

        $idPengajuan = filter_var($idPengajuanSesi, FILTER_VALIDATE_INT);

        if ($idPengajuan === false || $idPengajuan < 1) {
            $request->session()->forget('koreksi_pengajuan_id');

            abort(403);
        }

        $pengajuan = PengajuanPendataan::query()->find($idPengajuan);

        if (
            $pengajuan === null
            || $pengajuan->status !== StatusPengajuan::Revisi
            || $pengajuan->jenis_pengajuan !== JenisPengajuan::PendataanAwal
        ) {
            $request->session()->forget('koreksi_pengajuan_id');

            abort(403);
        }

        $request->attributes->set('pengajuan_koreksi', $pengajuan);

        return $next($request);
    }
}

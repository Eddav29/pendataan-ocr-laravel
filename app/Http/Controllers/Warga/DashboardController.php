<?php

declare(strict_types=1);

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Support\Masker;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $bagianDiizinkan = ['ringkasan', 'profil', 'kk', 'riwayat', 'administrasi'];
        $bagianInput = $request->string('bagian')->toString();
        $bagian = in_array($bagianInput, $bagianDiizinkan, true) ? $bagianInput : 'ringkasan';

        $user->load([
            'penduduk.wilayah',
            'penduduk.kartuKeluarga.wilayah',
            'penduduk.kartuKeluarga.anggota' => function ($query): void {
                $query->select([
                    'id_penduduk',
                    'id_kk',
                    'nik',
                    'nama_lengkap',
                    'jenis_kelamin',
                    'role_kk',
                    'status_hunian',
                ])->orderBy('role_kk')->orderBy('nama_lengkap');
            },
        ]);

        $riwayatPengajuan = PengajuanPendataan::query()
            ->where('id_user', $user->id_user)
            ->with(['dataUsulan:id_pengajuan,nama_lengkap_usulan,nik', 'kkTarget:id_kk,nomor_kk'])
            ->latest('tanggal_pengajuan')
            ->limit(20)
            ->get();

        $penduduk = $user->penduduk;
        $kartuKeluarga = $penduduk?->kartuKeluarga;

        return view('warga.dashboard', [
            'user' => $user,
            'bagian' => $bagian,
            'penduduk' => $penduduk,
            'nikTersamar' => $penduduk ? Masker::nik($penduduk->nik) : null,
            'kartuKeluarga' => $kartuKeluarga,
            'anggotaKk' => optional($kartuKeluarga)->anggota ?? collect(),
            'riwayatPengajuan' => $riwayatPengajuan,
            'pengajuanTerbaru' => $riwayatPengajuan->first(),
            'notifikasiTerbaru' => $user->notifications()->latest()->limit(5)->get(),
        ]);
    }
}

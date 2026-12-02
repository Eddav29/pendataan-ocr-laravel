<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Enums\KategoriLog;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Support\Masker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $nilaiLama
     * @param  array<string, mixed>|null  $nilaiBaru
     */
    public function catat(
        KategoriLog $kategori,
        string $aksi,
        ?string $targetTipe = null,
        ?int $targetId = null,
        ?array $nilaiLama = null,
        ?array $nilaiBaru = null,
        ?User $aktor = null,
    ): LogAktivitas {
        $pengguna = $aktor ?? Auth::user();
        $pengguna = $pengguna instanceof User ? $pengguna : null;

        return LogAktivitas::create([
            'id_user' => $pengguna?->id_user,
            'nama_aktor' => optional($pengguna)->nama ?? 'SISTEM',
            'kategori' => $kategori,
            'aksi' => $aksi,
            'target_tipe' => $targetTipe,
            'target_id' => $targetId,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            'nilai_lama' => $this->sanitasi($nilaiLama),
            'nilai_baru' => $this->sanitasi($nilaiBaru),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $nilai
     * @return array<string, mixed>|null
     */
    private function sanitasi(?array $nilai): ?array
    {
        if ($nilai === null) {
            return null;
        }

        $hasil = [];

        foreach ($nilai as $kunci => $isi) {
            $namaKunci = mb_strtolower((string) $kunci);

            if (Str::contains($namaKunci, ['password', 'kata_sandi', 'token'])) {
                continue;
            }

            if (is_array($isi)) {
                $hasil[$kunci] = $this->sanitasi($isi);

                continue;
            }

            if (is_string($isi)) {
                $adalahKunciNik = in_array($namaKunci, ['nik', 'nik_aktif', 'nik_lama', 'nik_baru'], true);
                $adalahNik = preg_match('/^[0-9]{16}$/D', $isi) === 1;

                if ($adalahKunciNik || $adalahNik) {
                    $hasil[$kunci] = Masker::nik($isi);

                    continue;
                }
            }

            $hasil[$kunci] = $isi;
        }

        return $hasil;
    }
}

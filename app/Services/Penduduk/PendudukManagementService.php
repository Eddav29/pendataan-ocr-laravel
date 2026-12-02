<?php

declare(strict_types=1);

namespace App\Services\Penduduk;

use App\Models\DataUsulan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PendudukManagementService
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Penduduk
    {
        return DB::transaction(function () use ($data): Penduduk {
            $this->validateKk($data);
            $this->ensureHeadAvailable($data);

            return Penduduk::query()->create($this->attributes($data));
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Penduduk $penduduk, array $data): Penduduk
    {
        return DB::transaction(function () use ($penduduk, $data): Penduduk {
            if (isset($data['nik']) && (string) $data['nik'] !== (string) $penduduk->nik) {
                throw ValidationException::withMessages(['nik' => 'NIK tidak dapat diubah setelah data penduduk dibuat.']);
            }

            if (isset($data['id_wilayah']) && $penduduk->id_kk !== null && (int) $data['id_wilayah'] !== (int) $penduduk->kartuKeluarga?->id_wilayah) {
                throw ValidationException::withMessages(['id_wilayah' => 'Wilayah penduduk yang masih berada dalam KK tidak dapat diubah.']);
            }

            if (($data['status_hunian'] ?? null) !== null && $data['status_hunian'] !== 'Tetap' && $penduduk->id_kk !== null) {
                throw ValidationException::withMessages(['status_hunian' => 'Keluarkan penduduk dari KK terlebih dahulu melalui pengelolaan KK.']);
            }

            $this->validateKk([
                'id_kk' => $penduduk->id_kk,
                'id_wilayah' => $data['id_wilayah'] ?? $penduduk->id_wilayah,
                'status_hunian' => $data['status_hunian'] ?? $penduduk->status_hunian?->value,
            ]);

            if (($data['role_kk'] ?? null) === 'KepalaKeluarga' && $penduduk->role_kk?->value !== 'KepalaKeluarga') {
                $this->ensureHeadAvailable([
                    'id_kk' => $penduduk->id_kk,
                    'role_kk' => 'KepalaKeluarga',
                ], $penduduk->id_penduduk);
            }

            $penduduk->update($this->attributes($data, false));

            return $penduduk->refresh();
        });
    }

    public function delete(Penduduk $penduduk): void
    {
        DB::transaction(function () use ($penduduk): void {
            $penduduk = Penduduk::query()->whereKey($penduduk->id_penduduk)->lockForUpdate()->firstOrFail();

            if ($penduduk->id_kk !== null) {
                throw ValidationException::withMessages(['penduduk' => 'Penduduk yang masih berada dalam KK tidak dapat dihapus.']);
            }
            if (User::query()->where('id_penduduk', $penduduk->id_penduduk)->exists()) {
                throw ValidationException::withMessages(['penduduk' => 'Penduduk yang terhubung ke akun pengguna tidak dapat dihapus.']);
            }
            if (PengajuanPendataan::query()->where('id_penduduk_target', $penduduk->id_penduduk)->exists()) {
                throw ValidationException::withMessages(['penduduk' => 'Penduduk yang memiliki riwayat pengajuan tidak dapat dihapus.']);
            }
            if (DataUsulan::query()->where('nik', $penduduk->nik)->exists()) {
                throw ValidationException::withMessages(['penduduk' => 'Penduduk yang memiliki data usulan historis tidak dapat dihapus.']);
            }

            $penduduk->delete();
        });
    }

    /** @param array<string, mixed> $data */
    private function validateKk(array $data): void
    {
        if (($data['status_hunian'] ?? null) !== 'Tetap') {
            return;
        }

        $kk = KartuKeluarga::query()->whereKey($data['id_kk'] ?? null)->first();
        if ($kk === null || (int) $kk->id_wilayah !== (int) ($data['id_wilayah'] ?? 0)) {
            throw ValidationException::withMessages(['id_kk' => 'KK harus berasal dari wilayah penduduk yang dipilih.']);
        }
    }

    /** @param array<string, mixed> $data */
    private function ensureHeadAvailable(array $data, ?int $kecualikanId = null): void
    {
        if (($data['role_kk'] ?? null) !== 'KepalaKeluarga' || empty($data['id_kk'])) {
            return;
        }

        KartuKeluarga::query()
            ->whereKey($data['id_kk'])
            ->lockForUpdate()
            ->firstOrFail();

        $exists = Penduduk::query()
            ->where('id_kk', $data['id_kk'])
            ->where('role_kk', 'KepalaKeluarga')
            ->when($kecualikanId !== null, fn ($query) => $query->whereKeyNot($kecualikanId))
            ->lockForUpdate()
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages(['role_kk' => 'KK tersebut sudah memiliki kepala keluarga.']);
        }
    }

    /** @param array<string, mixed> $data */
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, bool $includeIdentity = true): array
    {
        $fields = [
            'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'status_perkawinan',
            'status_hunian', 'golongan_darah', 'kewarganegaraan', 'berlaku_sampai', 'nim', 'nomor_sim',
            'golongan_sim', 'jurusan', 'alamat_lengkap', 'alamat_kartu', 'kategori_penghuni',
            'program_studi', 'pekerjaan', 'organisasi_perusahaan', 'kampus', 'keterangan_kamar',
        ];
        if ($includeIdentity) {
            $fields = array_merge(['nik', 'id_kk', 'id_wilayah', 'role_kk'], $fields);
        }

        return array_filter(
            array_intersect_key($data, array_flip($fields)),
            static fn (mixed $value): bool => $value !== null,
        );
    }
}

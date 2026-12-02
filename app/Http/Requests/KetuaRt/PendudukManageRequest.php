<?php

declare(strict_types=1);

namespace App\Http\Requests\KetuaRt;

use App\Enums\JenisKelamin;
use App\Enums\RoleKk;
use App\Enums\StatusHunian;
use App\Enums\StatusPerkawinan;
use App\Models\Penduduk;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PendudukManageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role_user->value === 'KetuaRT';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $penduduk = $this->route('penduduk');
        $id = $penduduk instanceof Penduduk ? $penduduk->id_penduduk : null;

        return [
            'nik' => [
                'required', 'digits:16',
                Rule::unique('penduduk', 'nik')->ignore($id, 'id_penduduk'),
            ],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:1900-01-01'],
            'jenis_kelamin' => ['required', Rule::enum(JenisKelamin::class)],
            'status_perkawinan' => ['required', Rule::enum(StatusPerkawinan::class)],
            'status_hunian' => ['required', Rule::enum(StatusHunian::class)],
            'id_wilayah' => ['required', 'integer', 'exists:wilayah,id_wilayah'],
            'id_kk' => ['nullable', 'integer', 'exists:kartu_keluarga,id_kk'],
            'role_kk' => ['nullable', Rule::enum(RoleKk::class)],
            'golongan_darah' => ['nullable', 'in:A,B,AB,O,-'],
            'kewarganegaraan' => ['nullable', 'in:WNI,WNA'],
            'berlaku_sampai' => ['nullable', 'date'],
            'nim' => ['nullable', 'string', 'max:20'],
            'nomor_sim' => ['nullable', 'string', 'max:50'],
            'golongan_sim' => ['nullable', 'string', 'max:20'],
            'jurusan' => ['nullable', 'string', 'max:150'],
            'alamat_lengkap' => ['nullable', 'string', 'max:2000'],
            'alamat_kartu' => ['nullable', 'string', 'max:2000'],
            'kategori_penghuni' => ['nullable', 'in:Mahasiswa,Pekerja'],
            'program_studi' => ['nullable', 'string', 'max:150'],
            'pekerjaan' => ['nullable', 'string', 'max:150'],
            'organisasi_perusahaan' => ['nullable', 'string', 'max:150'],
            'kampus' => ['nullable', 'string', 'max:150'],
            'keterangan_kamar' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $status = $this->string('status_hunian')->toString();
            $idKk = $this->input('id_kk');
            $role = $this->input('role_kk');

            if ($status === StatusHunian::Tetap->value && ($idKk === null || $idKk === '' || $role === null || $role === '')) {
                $validator->errors()->add('id_kk', 'Penduduk tetap harus terhubung ke KK dan memiliki peran KK.');
            }

            if ($status !== StatusHunian::Tetap->value && (($idKk !== null && $idKk !== '') || ($role !== null && $role !== ''))) {
                $validator->errors()->add('id_kk', 'Penduduk kontrak atau kos tidak boleh terhubung ke KK.');
            }
        });
    }

    /** @return array<string, mixed> */
    public function validatedData(): array
    {
        return $this->validated();
    }
}

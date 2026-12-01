<?php

declare(strict_types=1);

namespace App\Http\Requests\KetuaRt;

use App\Enums\JenisKelamin;
use App\Enums\RoleKk;
use App\Enums\StatusHunian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PendudukTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cari' => ['nullable', 'string', 'max:100'],
            'status_hunian' => ['nullable', Rule::enum(StatusHunian::class)],
            'jenis_kelamin' => ['nullable', Rule::enum(JenisKelamin::class)],
            'status_kk' => ['nullable', Rule::enum(RoleKk::class)],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'sort' => ['nullable', Rule::in(['nama_lengkap', 'tanggal_pendataan'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100, '10', '25', '50', '100'])],
            'ids' => ['sometimes', 'array'],
            'ids.*' => ['integer', 'distinct', Rule::exists('penduduk', 'id_penduduk')],
        ];
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        return $this->validated();
    }
}

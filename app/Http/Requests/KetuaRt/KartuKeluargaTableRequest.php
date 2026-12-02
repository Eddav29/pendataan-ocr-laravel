<?php

declare(strict_types=1);

namespace App\Http\Requests\KetuaRt;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KartuKeluargaTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'draw' => ['nullable', 'integer', 'min:0'],
            'start' => ['nullable', 'integer', 'min:0'],
            'length' => ['nullable', Rule::in([10, 25, 50, 100, '10', '25', '50', '100'])],
            'search' => ['nullable', 'array'],
            'search.value' => ['nullable', 'string', 'max:100'],
            'wilayah' => ['nullable', 'integer', 'exists:wilayah,id_wilayah'],
            'anggota_min' => ['nullable', 'integer', 'min:0'],
            'anggota_max' => ['nullable', 'integer', 'gte:anggota_min'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'sort' => ['nullable', Rule::in(['nomor_kk', 'jumlah_anggota', 'tanggal_pendataan'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        return $this->validated();
    }
}

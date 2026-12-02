<?php

declare(strict_types=1);

namespace App\Http\Requests\KetuaRt;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengajuanPendataanTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bagian' => ['nullable', Rule::in(['ringkasan', 'validasi'])],
            'draw' => ['nullable', 'integer', 'min:0'],
            'start' => ['nullable', 'integer', 'min:0'],
            'length' => ['nullable', Rule::in([10, 25, 50, 100, '10', '25', '50', '100'])],
            'search' => ['nullable', 'array'],
            'search.value' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(StatusPengajuan::class)],
            'jenis_pengajuan' => ['nullable', Rule::enum(JenisPengajuan::class)],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'sort' => ['nullable', Rule::in(['tanggal_pengajuan', 'status', 'jenis_pengajuan'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        return $this->validated();
    }
}

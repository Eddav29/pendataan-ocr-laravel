<?php

declare(strict_types=1);

namespace App\Http\Requests\Publik;

use App\Enums\JenisDokumen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EkstrakOcrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'foto' => ['required', 'file', 'max:5120'],
            'jenis_dokumen' => ['required', Rule::enum(JenisDokumen::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.required' => __('pendataan.ocr.validasi.foto_required'),
            'foto.file' => __('pendataan.ocr.validasi.foto_file'),
            'foto.max' => __('pendataan.ocr.validasi.foto_max'),
            'jenis_dokumen.required' => __('pendataan.ocr.validasi.jenis_dokumen_required'),
            'jenis_dokumen.enum' => __('pendataan.ocr.validasi.jenis_dokumen_enum'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class GantiKataSandiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kata_sandi_saat_ini' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                Password::defaults(),
                'confirmed',
                'different:kata_sandi_saat_ini',
            ],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $kataSandiAwal = config('pendataan.admin_password_awal');

                if (
                    $this->session()->get('wajib_ganti_kata_sandi') === true
                    && is_string($kataSandiAwal)
                    && $kataSandiAwal !== ''
                    && hash_equals($kataSandiAwal, (string) $this->input('password'))
                ) {
                    $validator->errors()->add(
                        'password',
                        __('pendataan.auth.kata_sandi_baru_tidak_boleh_sama_dengan_awal', [], 'id'),
                    );
                }
            },
        ];
    }
}

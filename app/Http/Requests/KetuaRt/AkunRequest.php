<?php

declare(strict_types=1);

namespace App\Http\Requests\KetuaRt;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AkunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role_user === RoleUser::KetuaRT;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $target = $this->akunTarget();
        $id = $target?->id_user;

        if ($target?->role_user === RoleUser::Sekretaris) {
            return [
                'nama' => ['required', 'string', 'max:100'],
                'email' => [
                    'required', 'string', 'email', 'max:191',
                    Rule::unique('users', 'email')->ignore($id, 'id_user'),
                ],
            ];
        }

        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:191',
                Rule::unique('users', 'email')->ignore($id, 'id_user'),
            ],
            'role_user' => ['required', Rule::in([RoleUser::Warga->value, RoleUser::KetuaRT->value])],
            'status_aktif' => ['required', Rule::in($this->statusValues())],
            'id_penduduk' => [
                'nullable', 'integer',
                Rule::exists('penduduk', 'id_penduduk')->whereNull('deleted_at'),
                Rule::unique('users', 'id_penduduk')->ignore($id, 'id_user'),
            ],
            'password' => [
                $this->isMethod('post') ? 'required' : 'nullable',
                'string',
                Password::defaults(),
                'confirmed',
            ],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $target = $this->akunTarget();

            if ($target?->role_user === RoleUser::Sekretaris) {
                return;
            }

            if ($this->input('role_user') === RoleUser::Warga->value && blank($this->input('id_penduduk'))) {
                $validator->errors()->add('id_penduduk', 'Akun Warga wajib terhubung dengan penduduk.');
            }
        });
    }

    /** @return array<string, mixed> */
    public function validatedData(): array
    {
        return $this->validated();
    }

    private function akunTarget(): ?User
    {
        $id = $this->route('idUser');

        return is_numeric($id) ? User::query()->find((int) $id) : null;
    }

    /** @return list<int> */
    private function statusValues(): array
    {
        return array_map(static fn (StatusAkun $status): int => $status->value, StatusAkun::cases());
    }
}

@extends('layouts.ketua-rt')

@section('title', $akun ? 'Edit Akun' : 'Tambah Akun')

@section('content')
    @php
        $edit = $akun !== null;
        $editSekretaris = $akun?->role_user === \App\Enums\RoleUser::Sekretaris;
    @endphp

    <section class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">{{ $edit ? 'Edit Akun' : 'Tambah Akun' }}</h1>
                <p class="mt-1 text-sm text-[#64748B]">
                    {{ $editSekretaris ? 'Akun Sekretaris hanya dapat diubah nama dan emailnya di sini.' : 'Role, status, dan penduduk menentukan hak akses akun.' }}
                </p>
            </div>
            <a href="{{ route('ketua-rt.akun.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677]">Kembali</a>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Periksa kembali data akun.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $edit ? route('ketua-rt.akun.update', $akun->id_user) : route('ketua-rt.akun.store') }}" class="space-y-4 rounded-2xl border border-[#E2E8F0] bg-white p-5 sm:p-6">
            @csrf
            @if ($edit)
                @method('PUT')
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm font-semibold">Nama akun
                    <input type="text" name="nama" required maxlength="100" autocomplete="name" value="{{ old('nama', $akun?->nama) }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm">
                    @error('nama')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                </label>

                <label class="text-sm font-semibold">Email
                    <input type="email" name="email" required maxlength="191" autocomplete="email" value="{{ old('email', $akun?->email) }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm">
                    @error('email')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                </label>

                @if ($editSekretaris)
                    <input type="hidden" name="role_user" value="{{ \App\Enums\RoleUser::Sekretaris->value }}">
                @else
                    <label class="text-sm font-semibold">Role
                        <select name="role_user" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                            @foreach ($daftarRole as $role)
                                <option value="{{ $role->value }}" @selected(old('role_user', $akun?->role_user?->value ?? \App\Enums\RoleUser::Warga->value) === $role->value)>{{ $role->value }}</option>
                            @endforeach
                        </select>
                        @error('role_user')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="text-sm font-semibold">Status akun
                        <select name="status_aktif" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                            @foreach ($statusAkun as $status)
                                <option value="{{ $status->value }}" @selected((string) old('status_aktif', $akun?->status_aktif?->value ?? \App\Enums\StatusAkun::Aktif->value) === (string) $status->value)>{{ $labelStatus[$status->value] }}</option>
                            @endforeach
                        </select>
                        @error('status_aktif')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>

                    <div class="text-sm font-semibold sm:col-span-2" data-combobox data-url="{{ route('ketua-rt.akun.cari-penduduk') }}" @if ($akun) data-kecuali="{{ $akun->id_user }}" @endif>
                        <label for="akun-penduduk">Penduduk terhubung</label>
                        <input type="hidden" name="id_penduduk" data-combobox-value value="{{ old('id_penduduk', $akun?->id_penduduk) }}">
                        <div class="mt-1 flex gap-2">
                            <input
                                id="akun-penduduk"
                                type="text"
                                data-combobox-input
                                autocomplete="off"
                                placeholder="Cari nama atau NIK penduduk"
                                value="{{ old('id_penduduk', $akun?->id_penduduk) ? $akun?->penduduk?->nama_lengkap : '' }}"
                                class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm font-normal"
                            >
                            <button type="button" data-combobox-clear class="min-h-11 shrink-0 rounded-xl border border-[#E2E8F0] px-3 text-sm font-semibold text-[#64748B]">Kosongkan</button>
                        </div>
                        <ul data-combobox-list hidden class="mt-1 max-h-64 overflow-y-auto rounded-xl border border-[#E2E8F0] bg-white p-1 shadow-lg"></ul>
                        <p data-combobox-status aria-live="polite" class="mt-1 text-sm font-normal text-[#64748B]">Ketik minimal 2 karakter untuk mencari.</p>
                        <span class="mt-1 block text-sm font-normal text-[#64748B]">Wajib untuk role Warga. Hanya penduduk yang belum punya akun yang muncul.</span>
                        @error('id_penduduk')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </div>
                @endif

                @unless ($editSekretaris)
                    <label class="text-sm font-semibold">Kata sandi {{ $edit ? '(opsional)' : '' }}
                        <input type="password" name="password" @required(! $edit) autocomplete="new-password" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm">
                        <span class="mt-1 block text-sm font-normal text-[#64748B]">{{ $edit ? 'Kosongkan bila tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.' }}</span>
                        @error('password')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="text-sm font-semibold">Konfirmasi kata sandi
                        <input type="password" name="password_confirmation" @required(! $edit) autocomplete="new-password" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm">
                    </label>
                @endunless
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-[#E2E8F0] pt-4">
                <a href="{{ route('ketua-rt.akun.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#1E293B]">Batal</a>
                <button type="submit" class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">{{ $edit ? 'Simpan perubahan' : 'Tambah akun' }}</button>
            </div>
        </form>
    </section>
@endsection

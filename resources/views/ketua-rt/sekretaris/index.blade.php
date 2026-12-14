@extends('layouts.ketua-rt')

@section('title', 'Manajemen Sekretaris')

@section('content')
    <section class="space-y-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Manajemen Sekretaris</h1>
            <p class="mt-1 text-sm text-[#64748B]">Ketua RT dapat menunjuk akun Warga aktif yang sudah terhubung dengan data Penduduk. Status Aktif dipakai sebagai kriteria karena sistem belum menyimpan verifikasi email terpisah.</p>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <section class="flex flex-col gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-[#1E293B]">Tunjuk Sekretaris</h2>
                <p class="mt-1 text-sm text-[#64748B]">Pilih akun Warga aktif yang sudah terhubung dengan data Penduduk melalui pencarian.</p>
            </div>
            <button type="button" data-dialog-buka="dialog-tambah-sekretaris" class="min-h-11 shrink-0 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Tambah Sekretaris</button>
        </section>

        @if ($calonSekretaris->isEmpty())
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Belum ada akun Warga aktif yang memenuhi syarat. Aktifkan akun Warga dan hubungkan dengan data Penduduk terlebih dahulu.</p>
        @endif

        <dialog id="dialog-tambah-sekretaris" data-dialog @if (old('id_user') !== null || $errors->any()) data-auto-open @endif class="w-[min(34rem,calc(100vw-2rem))] rounded-2xl border border-[#E2E8F0] bg-white p-0 shadow-xl backdrop:bg-slate-900/40">
            <form method="POST" action="{{ route('ketua-rt.sekretaris.store') }}" class="space-y-4 p-5 sm:p-6">
                @csrf
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-[#1E293B]">Tambah Sekretaris</h2>
                        <p class="mt-1 text-sm text-[#64748B]">Cari Penduduk berdasarkan nama atau NIK, lalu konfirmasi kata sandi Ketua RT.</p>
                    </div>
                    <button type="button" data-dialog-tutup aria-label="Tutup dialog" class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-[#E2E8F0] text-[#64748B]">✕</button>
                </div>

                <div data-combobox data-url="{{ route('ketua-rt.sekretaris.cari-penduduk') }}">
                    <label for="sekretaris-penduduk" class="mb-1 block text-sm font-semibold">Calon Sekretaris</label>
                    <input type="hidden" name="id_user" data-combobox-value value="{{ old('id_user') }}">
                    <div class="flex gap-2">
                        <input
                            id="sekretaris-penduduk"
                            type="text"
                            data-combobox-input
                            autocomplete="off"
                            placeholder="Cari nama atau NIK Penduduk"
                            class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"
                        >
                        <button type="button" data-combobox-clear class="min-h-11 shrink-0 rounded-xl border border-[#E2E8F0] px-3 text-sm font-semibold text-[#64748B]">Kosongkan</button>
                    </div>
                    <ul data-combobox-list hidden class="mt-1 max-h-64 overflow-y-auto rounded-xl border border-[#E2E8F0] bg-white p-1 shadow-lg"></ul>
                    <p data-combobox-status aria-live="polite" class="mt-1 text-sm text-[#64748B]">Ketik minimal 2 karakter untuk mencari.</p>
                    @error('id_user')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="sekretaris-password" class="mb-1 block text-sm font-semibold">Konfirmasi kata sandi Ketua RT</label>
                    <input id="sekretaris-password" type="password" name="kata_sandi_saat_ini" required autocomplete="current-password" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    @error('kata_sandi_saat_ini')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-wrap justify-end gap-2 border-t border-[#E2E8F0] pt-4">
                    <button type="button" data-dialog-tutup class="min-h-11 rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#1E293B]">Batal</button>
                    <button type="submit" class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Tunjuk Sekretaris</button>
                </div>
            </form>
        </dialog>

        <noscript>
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <h2 class="font-bold text-[#1E293B]">Tunjuk Sekretaris tanpa JavaScript</h2>
                @if ($calonSekretaris->isEmpty())
                    <p class="mt-3 text-sm text-[#64748B]">Belum ada akun Warga aktif yang memenuhi syarat.</p>
                @else
                    <form method="POST" action="{{ route('ketua-rt.sekretaris.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div>
                            <label for="sekretaris-id-user" class="mb-1 block text-sm font-semibold">Akun Warga</label>
                            <select id="sekretaris-id-user" name="id_user" required class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3">
                                <option value="">Pilih akun</option>
                                @foreach ($calonSekretaris as $calon)
                                    <option value="{{ $calon->id_user }}" @selected((string) old('id_user') === (string) $calon->id_user)>{{ $calon->nama }} — {{ $calon->penduduk?->nama_lengkap }} ({{ $calon->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="sekretaris-password-fallback" class="mb-1 block text-sm font-semibold">Konfirmasi kata sandi Ketua RT</label>
                            <input id="sekretaris-password-fallback" type="password" name="kata_sandi_saat_ini" required autocomplete="current-password" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Tunjuk Sekretaris</button>
                        </div>
                    </form>
                @endif
            </section>
        </noscript>

        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
            <div class="border-b border-[#E2E8F0] px-5 py-4">
                <h2 class="font-bold text-[#1E293B]">Sekretaris saat ini</h2>
                <p class="mt-1 text-sm text-[#64748B]">Sekretaris dapat menjalankan alur pengajuan dan melihat data administrasi; perubahan data selain alur tersebut tetap kewenangan Ketua RT.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#EAF2F8]/60 text-xs uppercase text-[#64748B]"><tr><th class="px-4 py-3">Nama akun</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Penduduk terhubung</th><th class="px-4 py-3">Cabut akses</th></tr></thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($daftarSekretaris as $sekretaris)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-[#1E293B]">{{ $sekretaris->nama }}</td>
                                <td class="px-4 py-3">{{ $sekretaris->email }}</td>
                                <td class="px-4 py-3">{{ $sekretaris->penduduk?->nama_lengkap ?? 'Tidak tersedia' }}</td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('ketua-rt.sekretaris.destroy', $sekretaris->id_user) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('DELETE')
                                        <label class="sr-only" for="sekretaris-password-{{ $sekretaris->id_user }}">Konfirmasi kata sandi Ketua RT</label>
                                        <input id="sekretaris-password-{{ $sekretaris->id_user }}" type="password" name="kata_sandi_saat_ini" required autocomplete="current-password" placeholder="Kata sandi Ketua RT" class="min-h-9 rounded-lg border border-[#E2E8F0] px-2 text-xs">
                                        <button type="submit" class="min-h-9 rounded-lg border border-red-200 px-3 text-xs font-semibold text-red-700">Cabut</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-[#64748B]">Belum ada Sekretaris yang ditunjuk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E2E8F0] px-4 py-4">{{ $daftarSekretaris->links() }}</div>
        </section>
    </section>
@endsection

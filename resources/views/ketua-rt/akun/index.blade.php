@extends('layouts.ketua-rt')

@section('title', 'Direktori Akun')

@section('content')
    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Manajemen Akun</h1>
                <p class="mt-1 text-sm text-[#64748B]">Kelola akun warga dan Ketua RT. Penunjukan Sekretaris tetap melalui halaman Manajemen Sekretaris.</p>
            </div>
            <a href="{{ route('ketua-rt.akun.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Tambah Akun</a>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="GET" action="{{ route('ketua-rt.akun.index') }}" class="grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2">
                <label for="akun-cari" class="mb-1 block text-sm font-semibold">Cari akun atau Penduduk</label>
                <input id="akun-cari" type="search" name="cari" maxlength="100" value="{{ $cari }}" placeholder="Nama atau email" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div>
                <label for="akun-role" class="mb-1 block text-sm font-semibold">Role</label>
                <select id="akun-role" name="role" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3">
                    <option value="">Semua role</option>
                    @foreach ($daftarRole as $role)
                        <option value="{{ $role->value }}" @selected($roleTerpilih === $role->value)>{{ $role->value }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="akun-status" class="mb-1 block text-sm font-semibold">Status akun</label>
                <select id="akun-status" name="status" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3">
                    <option value="">Semua status</option>
                    @foreach ($statusAkun as $status)
                        <option value="{{ $status->value }}" @selected((string) $statusTerpilih === (string) $status->value)>{{ $labelStatus[$status->value] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white">Terapkan</button>
                <a href="{{ route('ketua-rt.akun.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#1E293B]">Reset</a>
            </div>
        </form>

        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
            <div class="border-b border-[#E2E8F0] px-5 py-4">
                <h2 class="font-bold text-[#1E293B]">Daftar akun</h2>
                <p class="mt-1 text-sm text-[#64748B]">{{ $daftarAkun->total() }} akun ditemukan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#EAF2F8]/60 text-xs uppercase text-[#64748B]">
                        <tr><th class="px-4 py-3">Nama akun</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Penduduk terhubung</th><th class="px-4 py-3">Tindakan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($daftarAkun as $akun)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-[#1E293B]">{{ $akun->nama }}</td>
                                <td class="px-4 py-3">{{ $akun->email }}</td>
                                <td class="px-4 py-3">{{ $akun->role_user->value }}</td>
                                <td class="px-4 py-3">{{ $labelStatus[$akun->status_aktif->value] }}</td>
                                <td class="px-4 py-3">{{ $akun->penduduk?->nama_lengkap ?? 'Belum terhubung' }}@if ($akun->penduduk?->trashed()) <span class="text-xs text-amber-700">(data Penduduk diarsipkan)</span>@endif</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a href="{{ route('ketua-rt.akun.show', $akun->id_user) }}" class="font-semibold text-[#0B4677] hover:underline">Lihat</a>
                                        <a href="{{ route('ketua-rt.akun.edit', $akun->id_user) }}" class="font-semibold text-[#0B4677] hover:underline">Edit</a>
                                        @if ($akun->role_user !== \App\Enums\RoleUser::Sekretaris)
                                            <a href="{{ route('ketua-rt.akun.show', $akun->id_user) }}#hapus" class="font-semibold text-red-700 hover:underline">Hapus</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-[#64748B]">Tidak ada akun yang cocok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E2E8F0] px-4 py-4">{{ $daftarAkun->links() }}</div>
        </section>
    </section>
@endsection

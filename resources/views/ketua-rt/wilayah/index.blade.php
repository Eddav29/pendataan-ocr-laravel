@extends('layouts.ketua-rt')

@section('title', 'Manajemen Wilayah')

@section('content')
    <section class="space-y-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Manajemen Wilayah RT {{ $rt }} / RW {{ $rw }}</h1>
            <p class="mt-1 text-sm text-[#64748B]">Kelola alamat jalan, nomor rumah, dan blok yang dipakai dalam pendataan.</p>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if ($errors->has('wilayah'))
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('wilayah') }}</div>
        @endif

        @if (auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT)
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <div class="mb-4">
                <h2 class="text-lg font-bold text-[#1E293B]">{{ $wilayahForm ? 'Koreksi alamat wilayah' : 'Tambah wilayah' }}</h2>
                <p class="mt-1 text-sm text-[#64748B]">RT/RW mengikuti cakupan aplikasi. Kolom blok boleh dikosongkan.</p>
            </div>

            <form method="POST" action="{{ $wilayahForm ? route('ketua-rt.wilayah.update', $wilayahForm->id_wilayah) : route('ketua-rt.wilayah.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                @if ($wilayahForm)
                    @method('PUT')
                @endif
                <input type="hidden" name="rt" value="{{ $rt }}">
                <input type="hidden" name="rw" value="{{ $rw }}">

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="wilayah-nama-jalan" class="mb-1 block text-sm font-semibold">Nama jalan</label>
                    <input id="wilayah-nama-jalan" type="text" name="nama_jalan" maxlength="150" required value="{{ old('nama_jalan', $wilayahForm?->nama_jalan) }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    @error('nama_jalan')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="wilayah-nomor-rumah" class="mb-1 block text-sm font-semibold">Nomor rumah</label>
                    <input id="wilayah-nomor-rumah" type="text" name="nomor_rumah" maxlength="20" required value="{{ old('nomor_rumah', $wilayahForm?->nomor_rumah) }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    @error('nomor_rumah')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="wilayah-blok" class="mb-1 block text-sm font-semibold">Blok <span class="font-normal text-[#64748B]">(opsional)</span></label>
                    <input id="wilayah-blok" type="text" name="blok" maxlength="10" value="{{ old('blok', $wilayahForm?->blok) }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    @error('blok')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">RT / RW</label>
                    <p class="flex min-h-11 items-center rounded-xl border border-[#E2E8F0] bg-slate-50 px-3 text-sm text-[#475569]">{{ $rt }} / {{ $rw }}</p>
                    @error('rt')<p class="mt-1 text-sm text-red-700">RT tidak sesuai cakupan aplikasi.</p>@enderror
                    @error('rw')<p class="mt-1 text-sm text-red-700">RW tidak sesuai cakupan aplikasi.</p>@enderror
                </div>
                <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-3">
                    <button type="submit" class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">{{ $wilayahForm ? 'Simpan koreksi' : 'Tambah wilayah' }}</button>
                    @if ($wilayahForm)
                        <a href="{{ route('ketua-rt.wilayah.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#1E293B]">Batal</a>
                    @endif
                </div>
                </form>
            </section>
        @endif

        <form method="GET" action="{{ route('ketua-rt.wilayah.index') }}" class="flex flex-col gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:flex-row">
            <div class="flex-1">
                <label for="wilayah-cari" class="sr-only">Cari alamat</label>
                <input id="wilayah-cari" type="search" name="cari" maxlength="150" value="{{ $cari }}" placeholder="Cari nama jalan, nomor rumah, atau blok" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <button type="submit" class="min-h-11 rounded-xl border border-[#0B4677] px-5 text-sm font-bold text-[#0B4677]">Cari</button>
            @if ($cari !== '')
                <a href="{{ route('ketua-rt.wilayah.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#1E293B]">Reset</a>
            @endif
        </form>

        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
            <div class="border-b border-[#E2E8F0] px-5 py-4">
                <h2 class="font-bold text-[#1E293B]">Daftar alamat</h2>
                <p class="mt-1 text-sm text-[#64748B]">{{ $daftarWilayah->total() }} wilayah aktif; wilayah yang masih digunakan tidak dapat dihapus.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#EAF2F8]/60 text-xs uppercase text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3">Alamat</th>
                            <th class="px-4 py-3">RT / RW</th>
                            <th class="px-4 py-3">KK aktif</th>
                            <th class="px-4 py-3">{{ auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT ? 'Tindakan' : 'Akses' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($daftarWilayah as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-[#1E293B]">{{ $item->nama_jalan }}, No. {{ $item->nomor_rumah }}{{ $item->blok ? ' — Blok '.$item->blok : '' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-[#64748B]">{{ $item->rt }} / {{ $item->rw }}</td>
                                <td class="px-4 py-3 tabular-nums text-[#1E293B]">{{ $item->kartu_keluarga_count }}</td>
                                <td class="px-4 py-3">
                                    @if (auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('ketua-rt.wilayah.edit', $item->id_wilayah) }}" class="inline-flex min-h-9 items-center rounded-lg border border-[#E2E8F0] px-3 text-xs font-semibold text-[#0B4677]">Koreksi</a>
                                            <form method="POST" action="{{ route('ketua-rt.wilayah.destroy', $item->id_wilayah) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-9 items-center rounded-lg border border-red-200 px-3 text-xs font-semibold text-red-700">Hapus</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-[#64748B]">Hanya-baca</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-[#64748B]">Belum ada alamat yang cocok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E2E8F0] px-4 py-4">{{ $daftarWilayah->links() }}</div>
        </section>
    </section>
@endsection

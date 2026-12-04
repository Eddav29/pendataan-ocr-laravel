@extends('layouts.ketua-rt')

@section('title', 'Buat Kartu Keluarga')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Buat Kartu Keluarga</h1>
            <p class="mt-1 text-sm text-[#64748B]">KK dibuat tanpa anggota terlebih dahulu. Tambahkan anggota melalui alur pengelolaan KK.</p>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('ketua-rt.kk.store') }}" class="space-y-4 rounded-2xl border border-[#E2E8F0] bg-white p-5 sm:p-6">
            @csrf
            <div>
                <label for="id-wilayah" class="mb-1 block text-sm font-semibold">Alamat wilayah</label>
                <select id="id-wilayah" name="id_wilayah" required class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3">
                    <option value="">Pilih alamat</option>
                    @foreach ($wilayah as $item)
                        <option value="{{ $item->id_wilayah }}" @selected((string) old('id_wilayah') === (string) $item->id_wilayah)>{{ $item->nama_jalan }} No. {{ $item->nomor_rumah }}{{ $item->blok ? ' — Blok '.$item->blok : '' }}</option>
                    @endforeach
                </select>
                @error('id_wilayah')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="nomor-kk" class="mb-1 block text-sm font-semibold">Nomor KK <span class="font-normal text-[#64748B]">(opsional, 16 digit)</span></label>
                <input id="nomor-kk" name="nomor_kk" inputmode="numeric" maxlength="16" value="{{ old('nomor_kk') }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                @error('nomor_kk')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Jika nomor KK belum tersedia, KK tetap dapat dibuat. Warga yang terhubung ke KK ini akan melihat pengingat untuk menyampaikan nomornya kepada Ketua RT.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Buat KK</button>
                <a href="{{ route('ketua-rt.dashboard', ['bagian' => 'kk']) }}" class="inline-flex min-h-11 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#1E293B]">Batal</a>
            </div>
        </form>
    </section>
@endsection

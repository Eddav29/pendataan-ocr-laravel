@extends('layouts.warga')

@section('title', 'Ajukan '.$layanan->nama)

@section('content')
    <section class="mx-auto max-w-3xl space-y-5">
        <div>
            <a href="{{ route('warga.layanan.index') }}" class="text-sm font-bold text-[#0B4677] hover:underline">&larr; Kembali</a>
            <h1 class="mt-3 text-2xl font-bold text-[#1E293B]">Ajukan {{ $layanan->nama }}</h1>
            <p class="mt-1 text-sm text-[#64748B]">{{ $layanan->deskripsi }}</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('warga.layanan.store', $layanan) }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <div class="grid gap-4">
                    <label class="text-sm font-semibold text-[#1E293B]">Keperluan
                        <input name="keperluan" value="{{ old('keperluan') }}" required maxlength="500" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    </label>
                    <label class="text-sm font-semibold text-[#1E293B]">Keterangan tambahan
                        <textarea name="keterangan" maxlength="2000" rows="4" class="mt-1 w-full rounded-xl border border-[#E2E8F0] px-3 py-2">{{ old('keterangan') }}</textarea>
                    </label>
                    <label class="text-sm font-semibold text-[#1E293B]">Dokumen pendukung
                        <input type="file" name="dokumen[]" accept=".jpg,.jpeg,.png,.pdf" multiple class="mt-1 block min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 py-2 text-sm">
                        <span class="mt-1 block text-xs font-normal text-[#64748B]">JPG, PNG, atau PDF, maksimal 5 MB per berkas.</span>
                    </label>
                </div>
            </section>
            <button type="submit" data-cegah-ganda class="min-h-12 w-full rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">
                Kirim Pengajuan
            </button>
        </form>
    </section>
@endsection

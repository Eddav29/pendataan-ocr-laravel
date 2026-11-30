@extends('layouts.ketua-rt')

@section('title', __('pendataan.ui.dashboard', [], 'id'))

@section('content')
    <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-sm font-bold uppercase tracking-wide text-[#0B4677]">Dashboard Ketua RT</p>
        <h1 class="text-2xl font-bold">{{ __('pendataan.ui.sapaan', ['nama' => $user->nama], 'id') }}</h1>
        <p class="text-slate-700">Tinjau pengajuan pendataan, minta revisi, atau proses penolakan/persetujuan.</p>
    </section>

    <section class="grid gap-4">
        @forelse ($pengajuan as $item)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="font-bold text-slate-950">{{ $item->kode_pengajuan ?: $item->nomor_registrasi }}</p>
                        <p class="mt-1 break-words text-sm text-slate-600">{{ $item->dataUsulan?->nama_lengkap_usulan ?: 'Nama belum tersedia' }}</p>
                    </div>
                    <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-bold {{ $item->status->value === 'Pending' ? 'bg-[#F5EBD8] text-[#0B4677]' : ($item->status->value === 'Disetujui' ? 'bg-emerald-100 text-emerald-800' : ($item->status->value === 'Revisi' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800')) }}">
                        {{ $item->status->value }}
                    </span>
                </div>

                @if ($item->alasan_penolakan)
                    <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800">Alasan: {{ $item->alasan_penolakan }}</p>
                @endif
                @if ($item->catatan_revisi)
                    <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Catatan revisi: {{ $item->catatan_revisi }}</p>
                @endif

                @if (in_array($item->status->value, ['Pending', 'Revisi'], true))
                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        <form method="POST" action="{{ route('pendataan.approve', $item) }}">
                            @csrf
                            <button type="submit" data-cegah-ganda class="min-h-11 w-full rounded-xl bg-[#0B4677] px-4 font-bold text-white hover:bg-[#12385A]">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('pendataan.revisi', $item) }}" class="sm:col-span-2">
                            @csrf
                            <label for="catatan-revisi-{{ $item->id_pengajuan }}" class="sr-only">Catatan revisi</label>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <input id="catatan-revisi-{{ $item->id_pengajuan }}" name="catatan_revisi" required maxlength="2000" placeholder="Catatan revisi…" class="min-h-11 min-w-0 flex-1 rounded-xl border border-slate-300 px-3">
                                <button type="submit" class="min-h-11 rounded-xl border border-amber-500 px-4 font-bold text-amber-800 hover:bg-amber-50">Minta revisi</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('pendataan.tolak', $item) }}" class="sm:col-span-3">
                            @csrf
                            <label for="alasan-tolak-{{ $item->id_pengajuan }}" class="sr-only">Alasan penolakan</label>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <input id="alasan-tolak-{{ $item->id_pengajuan }}" name="alasan_penolakan" required maxlength="2000" placeholder="Alasan penolakan…" class="min-h-11 min-w-0 flex-1 rounded-xl border border-slate-300 px-3">
                                <button type="submit" class="min-h-11 rounded-xl border border-red-400 px-4 font-bold text-red-700 hover:bg-red-50">Tolak</button>
                            </div>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-600">Belum ada pengajuan pendataan.</div>
        @endforelse
    </section>
@endsection

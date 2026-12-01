@extends('layouts.ketua-rt')

@section('title', 'Layanan Administrasi')

@section('content')
    <section class="space-y-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi RT 07</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Pengajuan Layanan</h1>
        </div>

        <form method="GET" action="{{ route('ketua-rt.layanan.index') }}" class="grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:grid-cols-[1fr_220px_auto]">
            <div>
                <label for="cari-layanan" class="mb-1 block text-sm font-semibold">Cari pengajuan</label>
                <input id="cari-layanan" name="cari" value="{{ $kataCari }}" autocomplete="off" maxlength="100" placeholder="Kode, nama pemohon…" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm">
            </div>
            <div>
                <label for="status-layanan" class="mb-1 block text-sm font-semibold">Status</label>
                <select id="status-layanan" name="status" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                    <option value="">Semua status</option>
                    @foreach ($statusPilihan as $status)
                        <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="min-h-11 self-end rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Terapkan</button>
        </form>

        <div class="space-y-3">
            @forelse ($pengajuan as $item)
                <article class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-bold text-[#1E293B]">{{ $item->kode_pengajuan }}</p>
                            <p class="mt-1 text-sm text-[#64748B]">{{ $item->layanan->nama }} • {{ $item->pemohon->nama }}</p>
                            <p class="mt-1 text-xs text-[#64748B]">{{ $item->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ui.status-badge :status="$item->status" />
                            <a href="{{ route('ketua-rt.layanan.show', $item) }}" class="inline-flex min-h-9 items-center rounded-lg border border-[#E2E8F0] px-3 text-xs font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Detail</a>
                        </div>
                    </div>
                </article>
            @empty
                <x-ui.empty-state ikon="file-text" judul="Belum ada pengajuan layanan" deskripsi="Pengajuan administrasi Warga akan tampil di sini." />
            @endforelse
        </div>
        {{ $pengajuan->links() }}
    </section>
@endsection

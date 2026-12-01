@extends('layouts.ketua-rt')

@section('title', 'Layanan Administrasi')

@section('content')
    <section data-datatable-shell class="space-y-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi RT 07</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Pengajuan Layanan</h1>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center" data-datatable-toolbar><label class="min-w-0 flex-1"><span class="sr-only">Cari layanan</span><input type="search" data-datatable-search value="{{ $kataCari }}" placeholder="Cari kode, nama pemohon, atau penduduk…" class="min-h-10 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm focus:border-[#0B4677] focus:outline-none focus:ring-2 focus:ring-[#0B4677]/20"></label><button type="button" data-filter-toggle aria-expanded="false" aria-controls="filter-layanan" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-bold text-[#0B4677]">☷ Filter</button><select data-datatable-length aria-label="Jumlah data per halaman" class="min-h-10 rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option>10</option><option>25</option><option>50</option><option>100</option></select></div>
        <form id="filter-layanan" method="GET" action="{{ route('ketua-rt.layanan.index') }}" data-datatable-filters data-datatable-advanced hidden class="grid gap-3 rounded-xl border border-[#E2E8F0] bg-slate-50 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div><label for="status-layanan" class="mb-1 block text-sm font-semibold">Status</label><select id="status-layanan" name="status" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Semua status</option>@foreach ($statusPilihan as $status)<option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->value }}</option>@endforeach</select></div>
            <div><label for="jenis-layanan" class="mb-1 block text-sm font-semibold">Jenis layanan</label><select id="jenis-layanan" name="jenis_layanan" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Semua layanan</option>@foreach ($layananPilihan as $layanan)<option value="{{ $layanan->id_layanan }}" @selected(request('jenis_layanan') == $layanan->id_layanan)>{{ $layanan->nama }}</option>@endforeach</select></div><div><label class="mb-1 block text-sm font-semibold">Tanggal mulai</label><input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3"></div><div><label class="mb-1 block text-sm font-semibold">Tanggal akhir</label><input type="date" name="tanggal_akhir" value="{{ request('tanggal_akhir') }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3"></div>
            <div class="flex gap-2"><button type="submit" class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Terapkan</button><button type="button" data-datatable-reset class="min-h-11 rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold">Reset</button></div>
        </form><div data-datatable-chips hidden class="flex flex-wrap items-center gap-2 text-xs" aria-label="Filter aktif"></div>

        <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
            <div class="overflow-x-auto">
                <table data-datatable="layanan" data-url="{{ route('ketua-rt.layanan.data') }}" data-placeholder="Cari kode atau nama pemohon…" data-default-order="6" data-default-direction="desc" class="min-w-[960px] divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]"><tr>
                        <th class="px-4 py-3">No</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3" data-sort="nama_layanan">Layanan</th><th class="px-4 py-3">Pemohon</th><th class="px-4 py-3">Penduduk</th><th class="px-4 py-3" data-sort="status">Status</th><th class="px-4 py-3" data-sort="tanggal_pengajuan">Tanggal</th><th class="px-4 py-3">Aksi</th>
                    </tr></thead>
                    <tbody class="divide-y divide-[#E2E8F0]"></tbody>
                </table>
            </div>
        </div>
        <noscript>
            <div class="sr-only">@foreach ($pengajuan as $item) {{ $item->kode_pengajuan }} {{ $item->layanan->nama }} @endforeach</div>
        </noscript>
    </section>
@endsection

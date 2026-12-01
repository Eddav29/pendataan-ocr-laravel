@extends('layouts.ketua-rt')

@section('title', 'Pelaporan RT')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Pelaporan RT 07</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Ringkasan Kependudukan</h1>
                <p class="mt-1 text-sm text-[#64748B]">Data aktual penduduk, KK, pengajuan, wilayah, dan layanan.</p>
            </div>
            <a href="{{ route('ketua-rt.laporan.export', $filter) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#0B4677] px-4 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">
                Export CSV
            </a>
        </div>

        <form method="GET" action="{{ route('ketua-rt.laporan.index') }}" class="grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:grid-cols-[1fr_1fr_auto]">
            <div>
                <label for="laporan-mulai" class="mb-1 block text-sm font-semibold">Periode mulai</label>
                <input id="laporan-mulai" type="date" name="mulai" value="{{ $filter['mulai'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div>
                <label for="laporan-akhir" class="mb-1 block text-sm font-semibold">Periode akhir</label>
                <input id="laporan-akhir" type="date" name="akhir" value="{{ $filter['akhir'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <button type="submit" class="min-h-11 self-end rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Terapkan</button>
        </form>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.stat-item label="Penduduk" :nilai="$laporan['penduduk']['total']" keterangan="Data penduduk resmi" :aksen="true" />
            <x-ui.stat-item label="Kartu Keluarga" :nilai="$laporan['kk']['total']" keterangan="KK terdaftar" />
            <x-ui.stat-item label="Anggota KK" :nilai="$laporan['kk']['anggota']" keterangan="Terkait dengan KK" />
            <x-ui.stat-item label="Periode" :nilai="$laporan['periode']['mulai'].' s/d '.$laporan['periode']['akhir']" keterangan="Filter pengajuan" />
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <h2 class="font-bold text-[#1E293B]">Status Pengajuan Pendataan</h2>
                @if (empty($laporan['status_pendataan']))
                    <p class="mt-4 text-sm text-[#64748B]">Belum ada pengajuan pada periode ini.</p>
                @else
                    <dl class="mt-4 space-y-3">
                        @foreach ($laporan['status_pendataan'] as $status => $total)
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <dt class="text-[#64748B]">{{ $status }}</dt>
                                <dd class="font-bold tabular-nums text-[#1E293B]">{{ $total }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </section>

            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <h2 class="font-bold text-[#1E293B]">Status Layanan Administrasi</h2>
                @if (empty($laporan['status_layanan']))
                    <p class="mt-4 text-sm text-[#64748B]">Belum ada pengajuan layanan pada periode ini.</p>
                @else
                    <dl class="mt-4 space-y-3">
                        @foreach ($laporan['status_layanan'] as $status => $total)
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <dt class="text-[#64748B]">{{ $status }}</dt>
                                <dd class="font-bold tabular-nums text-[#1E293B]">{{ $total }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </section>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <h2 class="font-bold text-[#1E293B]">Komposisi Status Hunian</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl bg-[#EAF2F8] p-3"><dt class="text-[#64748B]">Tetap</dt><dd class="mt-1 text-lg font-bold">{{ $laporan['penduduk']['tetap'] }}</dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-[#64748B]">Kontrak</dt><dd class="mt-1 text-lg font-bold">{{ $laporan['penduduk']['kontrak'] }}</dd></div>
                    <div class="rounded-xl bg-slate-50 p-3"><dt class="text-[#64748B]">Kos</dt><dd class="mt-1 text-lg font-bold">{{ $laporan['penduduk']['kos'] }}</dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <h2 class="font-bold text-[#1E293B]">Tren Pengajuan Pendataan</h2>
                @if (empty($laporan['tren_pendataan']))
                    <p class="mt-4 text-sm text-[#64748B]">Belum ada tren pada periode ini.</p>
                @else
                    <dl class="mt-4 space-y-2">
                        @foreach ($laporan['tren_pendataan'] as $tren)
                            <div class="grid grid-cols-[100px_1fr_auto] items-center gap-3 text-sm">
                                <dt class="text-[#64748B]">{{ $tren['periode'] }}</dt>
                                <dd class="h-2 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full bg-[#0B4677]" style="width: {{ min(100, $tren['total'] * 10) }}%"></span></dd>
                                <dd class="font-bold tabular-nums">{{ $tren['total'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </section>
        </div>

        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
            <div class="border-b border-[#E2E8F0] px-5 py-4">
                <h2 class="font-bold text-[#1E293B]">Distribusi Wilayah dan Blok</h2>
            </div>
            <div class="overflow-x-auto">
                <table data-report-table class="min-w-full divide-x divide-y divide-[#E2E8F0] border border-[#E2E8F0] text-center align-middle text-sm">
                    <thead class="border-b-2 border-[#E2E8F0] bg-[#EAF2F8]/60 text-xs uppercase text-[#64748B]"><tr><th class="px-5 py-3">Wilayah</th><th class="px-5 py-3">Penduduk</th><th class="px-5 py-3">KK</th></tr></thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($laporan['wilayah'] as $wilayah)
                            <tr class="transition-colors hover:bg-[#EAF2F8]/40"><td class="px-5 py-3 font-medium">{{ $wilayah['nama'] }}</td><td class="px-5 py-3 tabular-nums">{{ $wilayah['penduduk'] }}</td><td class="px-5 py-3 tabular-nums">{{ $wilayah['kk'] }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-6 text-center text-[#64748B]">Belum ada data wilayah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection

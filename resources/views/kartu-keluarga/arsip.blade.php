@extends('layouts.ketua-rt')

@section('title', 'Arsip Kartu Keluarga')

@section('content')
    <section class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Arsip Kartu Keluarga</h1>
                <p class="mt-1 text-sm text-[#64748B]">Arsip tetap disimpan untuk menjaga riwayat. Penghapusan permanen tidak tersedia.</p>
            </div>
            <a href="{{ route('ketua-rt.dashboard', ['bagian' => 'kk']) }}" class="inline-flex min-h-10 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677]">Kembali ke daftar KK</a>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#EAF2F8]/60 text-xs uppercase text-[#64748B]">
                        <tr><th class="px-4 py-3">Nomor KK</th><th class="px-4 py-3">Alamat</th><th class="px-4 py-3">Alasan arsip</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Diarsipkan oleh</th><th class="px-4 py-3">Detail</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($daftarKk as $kk)
                            <tr>
                                <td class="px-4 py-3 font-mono">{{ $kk->nomor_kk ?: 'Belum bernomor' }}</td>
                                <td class="px-4 py-3">{{ $kk->wilayah?->nama_jalan }} No. {{ $kk->wilayah?->nomor_rumah }}{{ $kk->wilayah?->blok ? ' — Blok '.$kk->wilayah->blok : '' }}</td>
                                <td class="px-4 py-3">{{ ['salah_input' => 'Salah input', 'kk_ganda' => 'KK ganda', 'lainnya' => 'Lainnya'][$kk->deletion_reason] ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $kk->deleted_at?->format('d-m-Y H:i') ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $kk->deletedBy?->nama ?? 'Akun tidak tersedia' }}</td>
                                <td class="px-4 py-3"><a href="{{ route('ketua-rt.kk.arsip.show', $kk->id_kk) }}" class="font-semibold text-[#0B4677] hover:underline">Lihat arsip</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-[#64748B]">Belum ada KK yang diarsipkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E2E8F0] px-4 py-4">{{ $daftarKk->links() }}</div>
        </section>
    </section>
@endsection

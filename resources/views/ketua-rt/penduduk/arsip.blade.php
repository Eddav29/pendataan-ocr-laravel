@extends('layouts.ketua-rt')

@section('title', 'Arsip Penduduk')

@section('content')
    <section class="mx-auto max-w-7xl space-y-5">
        <div class="flex flex-col gap-3 border-b border-[#E2E8F0] pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Data historis</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Arsip Penduduk</h1>
                <p class="mt-1 text-sm text-[#64748B]">Data ini tidak tampil pada daftar aktif dan tidak dihapus permanen.</p>
            </div>
            <a href="{{ route('ketua-rt.dashboard', ['bagian' => 'penduduk']) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677] hover:bg-[#EAF2F8]">Kembali ke data aktif</a>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3">Nama penduduk</th>
                            <th class="px-4 py-3">NIK</th>
                            <th class="px-4 py-3">KK</th>
                            <th class="px-4 py-3">Diarsipkan pada</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($daftarPenduduk as $warga)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-[#1E293B]">{{ $warga->nama_lengkap }}</td>
                                <td class="px-4 py-3 font-mono tabular-nums text-[#64748B]">{{ \App\Support\Masker::nik($warga->nik) ?? '—' }}</td>
                                <td class="px-4 py-3 font-mono tabular-nums text-[#64748B]">{{ $warga->kartuKeluarga?->nomor_kk ? substr($warga->kartuKeluarga->nomor_kk, 0, 4).str_repeat('*', max(0, strlen($warga->kartuKeluarga->nomor_kk) - 4)) : '—' }}</td>
                                <td class="px-4 py-3 text-[#64748B]">{{ $warga->deleted_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-[#64748B]">Belum ada penduduk yang diarsipkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E2E8F0] p-4">{{ $daftarPenduduk->links() }}</div>
        </section>
    </section>
@endsection

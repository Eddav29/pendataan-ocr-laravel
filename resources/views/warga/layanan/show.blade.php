@extends('layouts.warga')

@section('title', 'Detail Pengajuan Layanan')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5">
        <div>
            <a href="{{ route('warga.layanan.index') }}" class="text-sm font-bold text-[#0B4677] hover:underline">&larr; Riwayat layanan</a>
            <div class="mt-3 flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">{{ $pengajuan->layanan->nama }}</p>
                    <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">{{ $pengajuan->kode_pengajuan }}</h1>
                </div>
                <x-ui.status-badge :status="$pengajuan->status" />
            </div>
        </div>

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
            <h2 class="font-bold text-[#1E293B]">Informasi Pengajuan</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-[#64748B]">Keperluan</dt><dd class="mt-1 break-words font-semibold">{{ $pengajuan->data_pengajuan['keperluan'] ?? '-' }}</dd></div>
                <div><dt class="text-[#64748B]">Tanggal pengajuan</dt><dd class="mt-1 font-semibold">{{ $pengajuan->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-[#64748B]">Keterangan</dt><dd class="mt-1 break-words">{{ $pengajuan->data_pengajuan['keterangan'] ?: '-' }}</dd></div>
            </dl>

            @if ($pengajuan->status->value === 'Revisi')
                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <p class="font-bold">Pengajuan memerlukan perbaikan</p>
                    <p class="mt-2">{{ $pengajuan->catatan_revisi ?: 'Periksa catatan validasi dan perbarui data.' }}</p>
                </div>
                <form method="POST" action="{{ route('warga.layanan.revisi', $pengajuan) }}" enctype="multipart/form-data" class="mt-5 grid gap-4">
                    @csrf
                    <label class="text-sm font-semibold">Keperluan
                        <input name="keperluan" value="{{ old('keperluan', $pengajuan->data_pengajuan['keperluan'] ?? '') }}" required maxlength="500" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    </label>
                    <label class="text-sm font-semibold">Keterangan tambahan
                        <textarea name="keterangan" maxlength="2000" rows="4" class="mt-1 w-full rounded-xl border border-[#E2E8F0] px-3 py-2">{{ old('keterangan', $pengajuan->data_pengajuan['keterangan'] ?? '') }}</textarea>
                    </label>
                    <label class="text-sm font-semibold">Dokumen pengganti atau tambahan
                        <input type="file" name="dokumen[]" accept=".jpg,.jpeg,.png,.pdf" multiple class="mt-1 block min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 py-2 text-sm">
                    </label>
                    <button type="submit" data-cegah-ganda class="min-h-11 rounded-xl bg-[#0B4677] px-4 font-bold text-white">Kirim Perbaikan</button>
                </form>
            @elseif ($pengajuan->status->value === 'Ditolak')
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-bold">Pengajuan ditolak</p>
                    <p class="mt-2">{{ $pengajuan->alasan_penolakan ?: 'Alasan belum dicatat.' }}</p>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
            <h2 class="font-bold text-[#1E293B]">Dokumen</h2>
            @if ($pengajuan->dokumen->isEmpty())
                <p class="mt-3 text-sm text-[#64748B]">Belum ada dokumen yang tersedia.</p>
            @else
                <ul class="mt-3 divide-y divide-[#E2E8F0]">
                    @foreach ($pengajuan->dokumen as $dokumen)
                        @if ($dokumen->jenis === 'keluaran' && $pengajuan->status->value === 'Selesai')
                            <li class="flex items-center justify-between gap-3 py-3">
                                <span class="min-w-0 break-words text-sm font-semibold">{{ $dokumen->nama_asli }}</span>
                                <a href="{{ route('warga.layanan.dokumen', [$pengajuan->id_pengajuan_layanan, $dokumen->id_dokumen_layanan]) }}" class="min-h-10 shrink-0 rounded-lg border border-[#0B4677] px-3 py-2 text-sm font-bold text-[#0B4677]">Unduh</a>
                            </li>
                        @elseif ($dokumen->jenis === 'pendukung')
                            <li class="py-3 text-sm text-[#64748B]">{{ $dokumen->nama_asli }} <span class="text-xs">(dokumen pendukung)</span></li>
                        @endif
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
            <h2 class="font-bold text-[#1E293B]">Riwayat Pemrosesan</h2>
            <ol class="mt-4 space-y-3">
                @foreach ($pengajuan->riwayat as $riwayat)
                    <li class="border-l-2 border-[#C9DDF0] pl-4">
                        <p class="text-sm font-bold text-[#1E293B]">{{ $riwayat->status->value }}</p>
                        <p class="mt-1 text-sm text-[#64748B]">{{ $riwayat->catatan ?: '-' }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">{{ $riwayat->waktu->translatedFormat('d M Y, H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    </section>
@endsection

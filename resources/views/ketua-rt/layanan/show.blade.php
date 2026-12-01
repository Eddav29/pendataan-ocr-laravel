@extends('layouts.ketua-rt')

@section('title', 'Detail Pengajuan Layanan')

@section('content')
    <section class="mx-auto max-w-4xl space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <a href="{{ route('ketua-rt.layanan.index') }}" class="text-sm font-bold text-[#0B4677] hover:underline">&larr; Daftar pengajuan</a>
                <p class="mt-3 text-xs font-bold uppercase tracking-wider text-[#0B4677]">{{ $pengajuan->layanan->nama }}</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">{{ $pengajuan->kode_pengajuan }}</h1>
            </div>
            <x-ui.status-badge :status="$pengajuan->status" />
        </div>

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
            <h2 class="font-bold text-[#1E293B]">Data Pemohon</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-[#64748B]">Nama</dt><dd class="mt-1 font-semibold">{{ $pengajuan->pemohon->nama }}</dd></div>
                <div><dt class="text-[#64748B]">Penduduk</dt><dd class="mt-1 font-semibold">{{ $pengajuan->penduduk?->nama_lengkap ?: '-' }}</dd></div>
                <div><dt class="text-[#64748B]">Keperluan</dt><dd class="mt-1 break-words font-semibold">{{ $pengajuan->data_pengajuan['keperluan'] ?? '-' }}</dd></div>
                <div><dt class="text-[#64748B]">Tanggal</dt><dd class="mt-1 font-semibold">{{ $pengajuan->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-[#64748B]">Keterangan</dt><dd class="mt-1 break-words">{{ $pengajuan->data_pengajuan['keterangan'] ?: '-' }}</dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
            <h2 class="font-bold text-[#1E293B]">Dokumen</h2>
            @if ($pengajuan->dokumen->isEmpty())
                <p class="mt-3 text-sm text-[#64748B]">Belum ada dokumen.</p>
            @else
                <ul class="mt-3 divide-y divide-[#E2E8F0]">
                    @foreach ($pengajuan->dokumen as $dokumen)
                        <li class="flex items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-semibold">{{ $dokumen->nama_asli }}</p>
                                <p class="text-xs text-[#64748B]">{{ ucfirst($dokumen->jenis) }}</p>
                            </div>
                            <a href="{{ route('ketua-rt.layanan.dokumen', [$pengajuan->id_pengajuan_layanan, $dokumen->id_dokumen_layanan]) }}" class="min-h-10 shrink-0 rounded-lg border border-[#0B4677] px-3 py-2 text-sm font-bold text-[#0B4677]">Unduh</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if (in_array($pengajuan->status->value, ['Pending', 'Diproses', 'Revisi'], true))
            <section class="grid gap-4 rounded-2xl border border-[#E2E8F0] bg-white p-5 lg:grid-cols-2">
                @if ($pengajuan->status->value === 'Pending')
                    <form method="POST" action="{{ route('ketua-rt.layanan.proses', $pengajuan) }}">
                        @csrf
                        <button type="submit" data-cegah-ganda class="min-h-11 w-full rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white">Mulai Proses</button>
                    </form>
                @endif
                @if ($pengajuan->status->value === 'Diproses')
                    <form method="POST" action="{{ route('ketua-rt.layanan.selesai', $pengajuan) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <label class="block text-sm font-semibold">Catatan penyelesaian
                            <textarea name="catatan_penyelesaian" maxlength="2000" rows="3" class="mt-1 w-full rounded-xl border border-[#E2E8F0] px-3 py-2"></textarea>
                        </label>
                        <label class="block text-sm font-semibold">Dokumen keluaran (opsional)
                            <input type="file" name="dokumen_keluaran" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 py-2 text-sm">
                        </label>
                        <button type="submit" data-cegah-ganda class="min-h-11 w-full rounded-xl bg-green-700 px-4 text-sm font-bold text-white">Selesaikan</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('ketua-rt.layanan.revisi', $pengajuan) }}" class="space-y-3">
                    @csrf
                    <label class="block text-sm font-semibold">Catatan revisi
                        <textarea name="catatan_revisi" required maxlength="2000" rows="3" class="mt-1 w-full rounded-xl border border-amber-300 px-3 py-2"></textarea>
                    </label>
                    <button type="submit" data-cegah-ganda class="min-h-11 w-full rounded-xl border border-amber-500 px-4 text-sm font-bold text-amber-900">Minta Revisi</button>
                </form>

                <form method="POST" action="{{ route('ketua-rt.layanan.tolak', $pengajuan) }}" class="space-y-3">
                    @csrf
                    <label class="block text-sm font-semibold">Alasan penolakan
                        <textarea name="alasan_penolakan" required maxlength="2000" rows="3" class="mt-1 w-full rounded-xl border border-red-300 px-3 py-2"></textarea>
                    </label>
                    <button type="submit" data-cegah-ganda onclick="return confirm('Tolak pengajuan ini?')" class="min-h-11 w-full rounded-xl border border-red-400 px-4 text-sm font-bold text-red-700">Tolak</button>
                </form>
            </section>
        @endif

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
            <h2 class="font-bold text-[#1E293B]">Riwayat Pemrosesan</h2>
            <ol class="mt-4 space-y-3">
                @foreach ($pengajuan->riwayat as $riwayat)
                    <li class="border-l-2 border-[#C9DDF0] pl-4">
                        <p class="text-sm font-bold">{{ $riwayat->status->value }}</p>
                        <p class="mt-1 text-sm text-[#64748B]">{{ $riwayat->catatan ?: '-' }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">{{ $riwayat->waktu->translatedFormat('d M Y, H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    </section>
@endsection

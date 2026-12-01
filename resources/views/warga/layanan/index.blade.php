@extends('layouts.warga')

@section('title', 'Layanan Administrasi')

@section('content')
    <section class="space-y-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Layanan RT 07</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Layanan Administrasi</h1>
            <p class="mt-1 text-sm text-[#64748B]">Ajukan kebutuhan administrasi dan pantau proses pemrosesannya.</p>
        </div>

        <section aria-labelledby="judul-katalog">
            <h2 id="judul-katalog" class="text-lg font-bold text-[#1E293B]">Layanan Tersedia</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @forelse ($layanan as $item)
                    <article class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                        <h3 class="font-bold text-[#1E293B]">{{ $item->nama }}</h3>
                        <p class="mt-2 text-sm leading-6 text-[#64748B]">{{ $item->deskripsi }}</p>
                        @if ($item->persyaratan)
                            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-[#64748B]">
                                @foreach ($item->persyaratan as $persyaratan)
                                    <li>{{ $persyaratan }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="{{ route('warga.layanan.create', $item) }}" class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">
                            Ajukan Layanan
                        </a>
                    </article>
                @empty
                    <x-ui.empty-state ikon="file-text" judul="Layanan belum tersedia" deskripsi="Katalog layanan administrasi belum memiliki layanan aktif." />
                @endforelse
            </div>
        </section>

        <section aria-labelledby="judul-riwayat-layanan" class="space-y-3">
            <h2 id="judul-riwayat-layanan" class="text-lg font-bold text-[#1E293B]">Riwayat Pengajuan</h2>
            @forelse ($riwayat as $item)
                <article class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-bold text-[#1E293B]">{{ $item->kode_pengajuan }}</p>
                            <p class="mt-1 text-sm text-[#64748B]">{{ $item->layanan->nama }} • {{ $item->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        <x-ui.status-badge :status="$item->status" />
                    </div>
                    <a href="{{ route('warga.layanan.show', $item) }}" class="mt-4 inline-flex min-h-10 items-center rounded-lg border border-[#E2E8F0] px-3 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">
                        Lihat detail
                    </a>
                </article>
            @empty
                <x-ui.empty-state ikon="clock" judul="Belum ada pengajuan" deskripsi="Pengajuan layanan administrasi Anda akan tampil di sini." />
            @endforelse
            {{ $riwayat->links() }}
        </section>
    </section>
@endsection

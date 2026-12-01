@php
    $layout = auth()->user()?->role_user->value === 'KetuaRT' ? 'layouts.ketua-rt' : 'layouts.warga';
@endphp

@extends($layout)

@section('title', 'Notifikasi')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5">
        <div class="flex items-end justify-between gap-3 border-b border-[#E2E8F0] pb-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Pusat Pembaruan</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Notifikasi</h1>
            </div>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit" class="min-h-10 rounded-lg border border-[#0B4677] px-3 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="space-y-3">
            @forelse ($notifikasi as $item)
                @php($data = $item->data)
                <article class="rounded-2xl border p-4 {{ $item->read_at ? 'border-[#E2E8F0] bg-white' : 'border-[#C9DDF0] bg-[#F7FAFD]' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-[#1E293B]">{{ $data['judul'] ?? 'Notifikasi' }}</p>
                            <p class="mt-1 text-sm leading-6 text-[#64748B]">{{ $data['pesan'] ?? '-' }}</p>
                            <p class="mt-2 text-xs text-[#64748B]">{{ $item->created_at->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        @if (! $item->read_at)
                            <span class="mt-1 size-2.5 shrink-0 rounded-full bg-[#0B4677]" aria-label="Belum dibaca"></span>
                        @endif
                    </div>
                    @if (! $item->read_at)
                        <form method="POST" action="{{ route('notifikasi.baca', $item->id) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="min-h-9 rounded-lg border border-[#E2E8F0] px-3 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">
                                Buka dan tandai dibaca
                            </button>
                        </form>
                    @elseif (is_string($data['tautan'] ?? null) && str_starts_with($data['tautan'], '/'))
                        <a href="{{ $data['tautan'] }}" class="mt-3 inline-flex min-h-9 items-center rounded-lg border border-[#E2E8F0] px-3 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">
                            Buka halaman terkait
                        </a>
                    @endif
                </article>
            @empty
                <x-ui.empty-state ikon="bell" judul="Belum ada notifikasi" deskripsi="Pembaruan aktivitas terkait akun Anda akan tampil di sini." />
            @endforelse
        </div>
        {{ $notifikasi->links() }}
    </section>
@endsection

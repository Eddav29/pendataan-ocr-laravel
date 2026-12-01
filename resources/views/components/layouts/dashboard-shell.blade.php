@props([
    'title',
    'roleLabel',
    'homeRoute',
    'user',
    'navItems' => [],
])

@php
    $mobilePrimaryItems = array_slice($navItems, 0, 4);
    $mobileExtraItems = array_slice($navItems, 4);
@endphp

<!DOCTYPE html>
<html lang="id" data-teks-memproses="{{ __('pendataan.ui.memproses', [], 'id') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <title>{{ $title }} — {{ __('pendataan.ui.nama_aplikasi', [], 'id') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FFFFFF] text-[#1E293B] antialiased">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#0B4677] focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-white focus:outline-none">
        Langsung ke konten
    </a>

    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Desktop Collapsible Sidebar --}}
        <aside
            data-sidebar
            data-collapsed="false"
            aria-label="{{ __('pendataan.ui.navigasi', [], 'id') }}"
            class="hidden lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:flex-col lg:border-r lg:border-[#E2E8F0] lg:bg-white lg:transition-[width] lg:duration-200"
        >
            <div class="flex min-h-16 items-center justify-between gap-2 border-b border-[#E2E8F0] px-4 py-3">
                <a href="{{ route($homeRoute) }}" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#0B4677] text-sm font-bold text-white" aria-hidden="true">RT</span>
                    <span data-sidebar-label class="min-w-0 truncate">
                        <span class="block truncate text-sm font-bold text-[#1E293B]">RT 07 / RW 06</span>
                        <span class="block truncate text-xs font-medium text-[#64748B]">{{ $roleLabel }}</span>
                    </span>
                </a>
                <button
                    type="button"
                    data-sidebar-toggle
                    aria-expanded="true"
                    aria-label="Ciutkan atau lebarkan navigasi samping"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] text-[#64748B] transition-colors hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                >
                    <x-ui.ikon nama="chevron-left" kelas="size-4 transition-transform duration-200" data-sidebar-chevron />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
                @foreach ($navItems as $item)
                    @php($aktif = (bool) ($item['aktif'] ?? false))
                    <a
                        href="{{ $item['href'] }}"
                        @if($aktif) aria-current="page" @endif
                        title="{{ $item['label'] }}"
                        class="group flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] {{ $aktif ? 'bg-[#0B4677] text-white' : 'text-[#1E293B] hover:bg-[#EAF2F8] hover:text-[#0B4677]' }}"
                    >
                        <x-ui.ikon :nama="$item['ikon']" kelas="size-5 shrink-0" />
                        <span data-sidebar-label class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-[#E2E8F0] p-3">
                <div data-sidebar-label class="mb-3 rounded-xl bg-[#EAF2F8] px-3 py-2.5">
                    <p class="truncate text-sm font-semibold text-[#1E293B]">{{ $user->nama }}</p>
                    <p class="mt-0.5 inline-flex rounded-full bg-[#F5EBD8] px-2 py-0.5 text-[11px] font-semibold text-[#0B4677]">{{ $roleLabel }}</p>
                </div>
                <div class="space-y-1">
                    <a
                        href="{{ route('notifikasi.index') }}"
                        class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold text-[#1E293B] transition-colors hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                    >
                        <x-ui.ikon nama="bell" kelas="size-5 shrink-0" />
                        <span data-sidebar-label class="truncate">Notifikasi</span>
                        @php($jumlahNotifikasiBelumDibaca = auth()->user()?->unreadNotifications()->count() ?? 0)
                        @if ($jumlahNotifikasiBelumDibaca > 0)
                            <span data-sidebar-label class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-[#0B4677] px-1.5 text-xs font-bold text-white">{{ $jumlahNotifikasiBelumDibaca }}</span>
                        @endif
                    </a>
                    <a
                        href="{{ route('akun.kata-sandi') }}"
                        @if(request()->routeIs('akun.kata-sandi')) aria-current="page" @endif
                        title="{{ __('pendataan.ui.ganti_kata_sandi', [], 'id') }}"
                        class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] {{ request()->routeIs('akun.kata-sandi') ? 'bg-[#0B4677] text-white' : 'text-[#1E293B] hover:bg-[#EAF2F8] hover:text-[#0B4677]' }}"
                    >
                        <x-ui.ikon nama="key" kelas="size-5 shrink-0" />
                        <span data-sidebar-label class="truncate">{{ __('pendataan.ui.ganti_kata_sandi', [], 'id') }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            data-cegah-ganda
                            title="{{ __('pendataan.ui.keluar', [], 'id') }}"
                            class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm font-semibold text-red-700 transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                        >
                            <x-ui.ikon nama="log-out" kelas="size-5 shrink-0" />
                            <span data-sidebar-label class="truncate">{{ __('pendataan.ui.keluar', [], 'id') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content Wrapper --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Mobile & Tablet Top Header --}}
            <header class="sticky top-0 z-30 border-b border-[#E2E8F0] bg-white/95 backdrop-blur lg:hidden">
                <div class="mx-auto flex min-h-14 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
                    <a href="{{ route($homeRoute) }}" class="flex min-w-0 items-center gap-2.5 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-[#0B4677] text-xs font-bold text-white" aria-hidden="true">RT</span>
                        <span class="min-w-0 truncate text-sm font-bold text-[#1E293B]">{{ $title }}</span>
                    </a>
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="hidden truncate text-xs font-medium text-[#64748B] sm:inline">{{ $user->nama }}</span>
                        @php($jumlahNotifikasiBelumDibaca = auth()->user()?->unreadNotifications()->count() ?? 0)
                        <a href="{{ route('notifikasi.index') }}" aria-label="Lihat notifikasi" class="relative inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] text-[#64748B] hover:bg-[#EAF2F8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">
                            <x-ui.ikon nama="bell" kelas="size-5" />
                            @if ($jumlahNotifikasiBelumDibaca > 0)
                                <span class="absolute right-1 top-1 inline-flex min-w-4 items-center justify-center rounded-full bg-[#0B4677] px-1 text-[10px] font-bold text-white">{{ $jumlahNotifikasiBelumDibaca }}</span>
                            @endif
                        </a>
                        <span class="shrink-0 rounded-full bg-[#F5EBD8] px-2.5 py-1 text-xs font-semibold text-[#0B4677]">{{ $roleLabel }}</span>
                    </div>
                </div>
            </header>

            <main id="konten-utama" class="safe-area-main-bottom mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                @if (session('status'))
                    <div class="mb-5" aria-live="polite">
                        <x-ui.alert tipe="sukses">{{ session('status') }}</x-ui.alert>
                    </div>
                @endif
                @if ($pesanGalat = session('galat', session('error')))
                    <div class="mb-5" aria-live="polite">
                        <x-ui.alert tipe="galat">{{ $pesanGalat }}</x-ui.alert>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Mobile & Tablet Fixed Bottom Navigation (Max 5 Items) --}}
    <nav
        aria-label="Navigasi bawah"
        class="safe-area-bottom fixed inset-x-0 bottom-0 z-40 border-t border-[#E2E8F0] bg-white/95 backdrop-blur lg:hidden"
    >
        <ul class="mx-auto grid max-w-xl grid-cols-5 items-stretch gap-1 px-1 pt-1">
            @foreach ($mobilePrimaryItems as $item)
                @php($aktif = (bool) ($item['aktif'] ?? false))
                <li>
                    <a
                        href="{{ $item['href'] }}"
                        @if($aktif) aria-current="page" @endif
                        class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 py-1.5 text-[11px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] {{ $aktif ? 'bg-[#EAF2F8] text-[#0B4677]' : 'text-[#64748B] hover:text-[#0B4677]' }}"
                    >
                        <x-ui.ikon :nama="$item['ikon']" kelas="size-5 shrink-0" />
                        <span class="max-w-full truncate">{{ $item['label_singkat'] ?? $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
            <li>
                <button
                    type="button"
                    data-more-toggle
                    aria-expanded="false"
                    aria-controls="drawer-lainnya"
                    class="flex min-h-12 w-full flex-col items-center justify-center gap-1 rounded-lg px-1 py-1.5 text-[11px] font-semibold text-[#64748B] transition-colors hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                >
                    <x-ui.ikon nama="more-horizontal" kelas="size-5 shrink-0" />
                    <span class="max-w-full truncate">Lainnya</span>
                </button>
            </li>
        </ul>
    </nav>

    {{-- Mobile "Lainnya" Bottom Sheet Drawer --}}
    <div
        id="drawer-lainnya"
        data-more-drawer
        hidden
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-drawer-lainnya"
        class="fixed inset-0 z-50 lg:hidden"
    >
        <div data-more-close class="fixed inset-0 bg-slate-900/40"></div>
        <div class="safe-area-bottom fixed inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto overscroll-contain rounded-t-2xl border-t border-[#E2E8F0] bg-white p-5">
            <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
                <div class="min-w-0">
                    <h2 id="judul-drawer-lainnya" class="truncate text-base font-bold text-[#1E293B]">{{ $user->nama }}</h2>
                    <p class="mt-0.5 text-xs font-medium text-[#64748B]">{{ $roleLabel }} • RT 07 RW 06</p>
                </div>
                <button
                    type="button"
                    data-more-close
                    aria-label="Tutup menu lainnya"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-[#E2E8F0] text-[#64748B] hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                >
                    <x-ui.ikon nama="x" kelas="size-5" />
                </button>
            </div>

            <div class="mt-4 space-y-1.5">
                @foreach ($mobileExtraItems as $item)
                    @php($aktif = (bool) ($item['aktif'] ?? false))
                    <a
                        href="{{ $item['href'] }}"
                        @if($aktif) aria-current="page" @endif
                        class="flex min-h-12 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] {{ $aktif ? 'bg-[#0B4677] text-white' : 'text-[#1E293B] hover:bg-[#EAF2F8] hover:text-[#0B4677]' }}"
                    >
                        <x-ui.ikon :nama="$item['ikon']" kelas="size-5 shrink-0" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach

                <a
                    href="{{ route('akun.kata-sandi') }}"
                    class="flex min-h-12 items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-[#1E293B] transition-colors hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                >
                    <x-ui.ikon nama="key" kelas="size-5 shrink-0" />
                    <span>{{ __('pendataan.ui.ganti_kata_sandi', [], 'id') }}</span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="pt-2">
                    @csrf
                    <button
                        type="submit"
                        data-cegah-ganda
                        class="flex min-h-12 w-full items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-left text-sm font-semibold text-red-700 transition-colors hover:bg-red-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                    >
                        <x-ui.ikon nama="log-out" kelas="size-5 shrink-0" />
                        <span>{{ __('pendataan.ui.keluar', [], 'id') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>


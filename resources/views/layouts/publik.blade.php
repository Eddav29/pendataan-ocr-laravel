<!DOCTYPE html>
<html lang="id" data-teks-memproses="{{ __('pendataan.ui.memproses', [], 'id') }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <title>@yield('title', config('app.name'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden bg-[#FFFFFF] text-[#1E293B] antialiased">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#0B4677] focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-white focus:outline-none">
        Langsung ke konten
    </a>

    <header class="sticky top-0 z-40 border-b border-[#E2E8F0] bg-white/95 backdrop-blur">
        <div class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('beranda') }}" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2" aria-label="{{ __('pendataan.ui.nama_aplikasi', [], 'id') }}">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#0B4677] text-sm font-bold text-white" aria-hidden="true">RT</span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-bold leading-tight text-[#1E293B]">{{ __('pendataan.ui.nama_aplikasi', [], 'id') }}</span>
                    <span class="block truncate text-xs font-medium text-[#64748B]">RT 07 RW 06 • Jatimulyo</span>
                </span>
            </a>

            @php($navLinks = [
                ['label' => 'Alur Pendataan', 'href' => route('beranda').'#alur-pendataan'],
                ['label' => 'Lacak Pengajuan', 'href' => route('lacak.index')],
                ['label' => 'Pendataan Otomatis', 'href' => route('pendataan-otomatis.create')],
            ])

            {{-- Desktop & Tablet Navigation --}}
            <nav aria-label="{{ __('pendataan.ui.navigasi', [], 'id') }}" class="hidden items-center gap-1 md:flex">
                @foreach ($navLinks as $item)
                    <a href="{{ $item['href'] }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-[#1E293B] transition-colors hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <a href="{{ route('login') }}" class="ml-2 inline-flex min-h-11 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">
                    {{ __('pendataan.ui.masuk', [], 'id') }}
                </a>
            </nav>

            <span class="hidden md:block" aria-hidden="true"></span>
        </div>
    </header>

    <main id="konten-utama" class="safe-area-main-bottom min-w-0 md:pb-0">
        @if (session('status'))
            <div data-feedback-success class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8" aria-live="polite">
                <x-ui.alert tipe="sukses">{{ session('status') }}</x-ui.alert>
            </div>
        @endif
        @if ($pesanGalat = session('galat', session('error')))
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8" aria-live="polite">
                <x-ui.alert tipe="galat">{{ $pesanGalat }}</x-ui.alert>
            </div>
        @endif
        @yield('content')
    </main>

    <div id="feedback-modal" hidden class="fixed inset-0 z-[70] grid place-items-center bg-slate-950/45 p-4" role="presentation">
        <div class="w-full max-w-md rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="feedback-modal-title" aria-describedby="feedback-modal-message" tabindex="-1">
            <div class="flex items-start gap-4">
                <span data-feedback-icon class="grid size-11 shrink-0 place-items-center rounded-full bg-[#F5EBD8] text-lg font-bold text-[#0B4677]" aria-hidden="true">!</span>
                <div class="min-w-0 flex-1">
                    <h2 id="feedback-modal-title" data-feedback-title class="text-lg font-bold text-[#1E293B]">Informasi</h2>
                    <p id="feedback-modal-message" data-feedback-message class="mt-2 whitespace-pre-line text-sm leading-6 text-[#64748B]"></p>
                </div>
                <button type="button" data-feedback-close class="grid size-10 shrink-0 place-items-center rounded-lg text-xl text-[#64748B] hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]" aria-label="Tutup">&times;</button>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" data-feedback-cancel hidden class="min-h-11 rounded-xl border border-[#CBD5E1] px-4 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">Batal</button>
                <button type="button" data-feedback-confirm class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">Mengerti</button>
            </div>
        </div>
    </div>

    <footer class="border-t border-[#E2E8F0] bg-[#FFFFFF]">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-6 md:grid-cols-2 lg:px-8">
            <div>
                <p class="text-sm font-bold text-[#1E293B]">{{ __('pendataan.ui.nama_aplikasi', [], 'id') }}</p>
                <p class="mt-1.5 max-w-md text-sm leading-6 text-[#64748B]">
                    Layanan pendataan warga berdomisili untuk lingkungan RT 07 RW 06, Kelurahan Jatimulyo, Kota Malang.
                </p>
            </div>
            <div class="flex flex-col gap-2 md:items-end md:text-right">
                <div class="flex flex-wrap gap-4 text-sm font-medium text-[#0B4677]">
                    <a href="{{ route('pendataan-otomatis.create') }}" class="hover:underline">Pendataan Otomatis</a>
                    <a href="{{ route('lacak.index') }}" class="hover:underline">Lacak Pengajuan</a>
                    <a href="{{ route('login') }}" class="hover:underline">{{ __('pendataan.ui.masuk', [], 'id') }}</a>
                </div>
                <p class="text-xs text-[#64748B]">&copy; {{ now()->year }} Pengurus RT 07 RW 06 Jatimulyo</p>
            </div>
        </div>
    </footer>

    <nav aria-label="Navigasi bawah" class="safe-area-bottom fixed inset-x-0 bottom-0 z-40 border-t border-[#E2E8F0] bg-white/95 backdrop-blur md:hidden">
        <ul class="mx-auto grid max-w-xl grid-cols-4 items-stretch gap-1 px-1 pt-1">
            <li>
                <a href="{{ route('beranda') }}#alur-pendataan" class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 py-1.5 text-[11px] font-semibold text-[#64748B] transition-colors hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">
                    <x-ui.ikon nama="home" kelas="size-5" />
                    <span>Alur</span>
                </a>
            </li>
            <li>
                <a href="{{ route('lacak.index') }}" class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 py-1.5 text-[11px] font-semibold text-[#64748B] transition-colors hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">
                    <x-ui.ikon nama="search" kelas="size-5" />
                    <span>Lacak</span>
                </a>
            </li>
            <li>
                <a href="{{ route('pendataan-otomatis.create') }}" class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 py-1.5 text-[11px] font-semibold text-[#64748B] transition-colors hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">
                    <x-ui.ikon nama="file-text" kelas="size-5" />
                    <span>Pendataan</span>
                </a>
            </li>
            <li>
                <a href="{{ route('login') }}" class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 py-1.5 text-[11px] font-semibold text-[#64748B] transition-colors hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">
                    <x-ui.ikon nama="user" kelas="size-5" />
                    <span>Masuk</span>
                </a>
            </li>
        </ul>
    </nav>
</body>
</html>

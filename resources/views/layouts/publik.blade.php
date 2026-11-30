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
<body class="min-h-screen bg-white text-slate-800 antialiased">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#0B4677] focus:px-4 focus:py-3 focus:text-white">
        Langsung ke konten
    </a>
    <header class="sticky top-0 z-40 border-b border-slate-200/90 bg-white/95 backdrop-blur">
        <div class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('beranda') }}" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2" aria-label="{{ __('pendataan.ui.nama_aplikasi', [], 'id') }}">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#0B4677] text-sm font-bold text-white" aria-hidden="true">RT</span>
                <span class="hidden text-sm font-bold leading-tight text-slate-900 min-[420px]:block">
                    {{ __('pendataan.ui.nama_aplikasi', [], 'id') }}<br>
                    <span class="font-medium text-slate-500">RT 07</span>
                </span>
            </a>
            @php($menu = [
                ['label' => 'Lacak Pengajuan', 'route' => 'lacak.index'],
                ['label' => __('pendataan.ui.masuk', [], 'id'), 'route' => 'login'],
            ])
            <nav aria-label="{{ __('pendataan.ui.navigasi', [], 'id') }}" class="flex items-center gap-1 sm:gap-2">
                @foreach ($menu as $item)
                    <a href="{{ route($item['route']) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg px-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2 sm:px-4">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </header>
    <main id="konten-utama" class="min-w-0">
        @if (session('status'))
            <x-ui.alert tipe="sukses">{{ session('status') }}</x-ui.alert>
        @endif
        @if ($pesanGalat = session('galat', session('error')))
            <x-ui.alert tipe="galat">{{ $pesanGalat }}</x-ui.alert>
        @endif
        @yield('content')
    </main>
    <footer class="border-t border-slate-200 bg-slate-50">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-6 md:grid-cols-2 lg:px-8">
            <div>
                <p class="font-bold text-slate-900">{{ __('pendataan.ui.nama_aplikasi', [], 'id') }}</p>
                <p class="mt-2 max-w-md text-sm leading-6 text-slate-600">Layanan pendataan warga berdomisili untuk lingkungan RT 07 yang tertata, aman, dan mudah dilacak.</p>
            </div>
            <div class="md:text-right">
                <p class="text-sm font-semibold text-slate-900">Pelayanan warga RT 07</p>
                <p class="mt-2 text-sm text-slate-500">&copy; {{ now()->year }} Sistem Informasi Pendataan Warga</p>
            </div>
        </div>
    </footer>
</body>
</html>

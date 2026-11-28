<!DOCTYPE html>
<html lang="id" data-teks-memproses="{{ __('pendataan.ui.memproses', [], 'id') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('ketua-rt.dashboard') }}" class="text-lg font-bold text-slate-900">
                {{ __('pendataan.ui.nama_aplikasi', [], 'id') }}
            </a>
            @php($menu = [
                ['label' => __('pendataan.ui.dashboard', [], 'id'), 'route' => 'ketua-rt.dashboard'],
                ['label' => __('pendataan.ui.ganti_kata_sandi', [], 'id'), 'route' => 'akun.kata-sandi'],
            ])
            <nav aria-label="{{ __('pendataan.ui.navigasi', [], 'id') }}" class="flex flex-wrap items-center gap-2">
                @foreach ($menu as $item)
                    <a href="{{ route($item['route']) }}" class="inline-flex min-h-11 items-center rounded-lg px-4 font-semibold text-blue-800 hover:bg-blue-50">
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" data-cegah-ganda class="min-h-11 rounded-lg bg-slate-900 px-4 font-semibold text-white hover:bg-slate-700">
                        {{ __('pendataan.ui.keluar', [], 'id') }}
                    </button>
                </form>
            </nav>
        </div>
    </header>
    <main class="mx-auto grid max-w-5xl gap-5 px-4 py-8">
        @if (session('status'))
            <x-ui.alert tipe="sukses">{{ session('status') }}</x-ui.alert>
        @endif
        @if ($pesanGalat = session('galat', session('error')))
            <x-ui.alert tipe="galat">{{ $pesanGalat }}</x-ui.alert>
        @endif
        @yield('content')
    </main>
</body>
</html>

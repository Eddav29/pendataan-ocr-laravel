<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-slate-100 px-4 py-8 text-slate-900">
    <main class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-sm font-bold uppercase tracking-wide text-blue-800">{{ config('app.name') }}</p>
        <p class="mt-6 text-6xl font-black tracking-tight text-blue-900" aria-label="Kode kesalahan">@yield('code')</p>
        <h1 class="mt-4 text-3xl font-bold">@yield('title')</h1>
        <p class="mt-3 text-slate-700">@yield('message')</p>
        @yield('details')
        @php
            $code = (int) trim($__env->yieldContent('code'));
            $actionUrl = match ($code) {
                401 => route('login'),
                419 => url()->current(),
                default => route('beranda'),
            };
            $actionLabel = $code === 401
                ? 'Masuk'
                : ($code === 419 ? 'Muat ulang halaman' : __('pendataan.ui.kembali_beranda', [], 'id'));
        @endphp
        <a href="{{ $actionUrl }}" class="mt-6 inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 font-semibold text-white hover:bg-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-800 focus-visible:ring-offset-2">
            {{ $actionLabel }}
        </a>
    </main>
</body>
</html>

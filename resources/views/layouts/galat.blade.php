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
        @yield('content')
        <a href="{{ route('beranda') }}" class="mt-6 inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 font-semibold text-white hover:bg-slate-700">
            {{ __('pendataan.ui.kembali_beranda', [], 'id') }}
        </a>
    </main>
</body>
</html>

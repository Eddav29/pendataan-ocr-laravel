<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengecekan halaman error</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100 px-4 py-8 text-slate-900">
    <main class="mx-auto w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-sm font-bold uppercase tracking-wide text-blue-800">{{ config('app.name') }}</p>
        <h1 class="mt-4 text-3xl font-bold">Pengecekan halaman error</h1>
        <p class="mt-3 text-slate-700">Pilih kode untuk melihat tampilan error tanpa membuka detail teknis.</p>
        <ul class="mt-6 grid gap-3 sm:grid-cols-2">
            @foreach ($codes as $code)
                <li>
                    <a href="{{ url('/dev/errors/'.$code) }}" class="flex min-h-11 items-center justify-between rounded-lg border border-slate-200 px-4 font-semibold text-blue-900 hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-800">
                        <span>Kode {{ $code }}</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </main>
</body>
</html>

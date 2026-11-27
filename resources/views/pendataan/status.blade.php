<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status Pengajuan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <main class="mx-auto max-w-3xl px-4 py-10">
        @if (session('success'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-green-800">{{ session('success') }}</div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-semibold text-blue-700">{{ $pengajuan->nomor_registrasi }}</p>
            <h1 class="mt-2 text-2xl font-bold">Status Pengajuan: {{ $pengajuan->status->value }}</h1>
            <p class="mt-3 text-slate-600">
                Pengajuan Anda belum menjadi data Penduduk permanen sampai disetujui oleh Ketua RT.
            </p>

            @if ($pengajuan->dataUsulan)
                <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-slate-500">Nama</dt><dd class="font-semibold">{{ $pengajuan->dataUsulan->nama_lengkap_usulan }}</dd></div>
                    <div><dt class="text-sm text-slate-500">NIK</dt><dd class="font-semibold">{{ $pengajuan->dataUsulan->nik }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Alamat usulan</dt><dd class="font-semibold">{{ $pengajuan->dataUsulan->alamat_lengkap ?? '-' }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Tujuan KK</dt><dd class="font-semibold">{{ $pengajuan->kkTarget?->nomor_kk ?? 'KK baru' }}</dd></div>
                </dl>
            @endif

            <a href="{{ route('pendataan.create') }}" class="mt-6 inline-block rounded-lg bg-slate-900 px-5 py-2 font-semibold text-white">Kembali</a>
        </section>
    </main>
</body>
</html>

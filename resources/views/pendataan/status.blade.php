<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status Pengajuan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <main class="mx-auto max-w-4xl px-4 py-10">
        @if (session('success'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-green-800">{{ session('success') }}</div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <p class="text-sm font-semibold text-blue-700">{{ $pengajuan->nomor_registrasi }}</p>
            <h1 class="mt-2 text-2xl font-bold">Status Pengajuan: {{ $pengajuan->status->value }}</h1>
            <p class="mt-3 text-slate-600">
                Pengajuan Anda belum menjadi data Penduduk permanen sampai disetujui oleh Ketua RT atau Sekretaris.
            </p>

            @if ($pengajuan->dataUsulan)
                <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-slate-500">Nama</dt><dd class="font-semibold">{{ $pengajuan->dataUsulan->nama_lengkap_usulan }}</dd></div>
                    <div><dt class="text-sm text-slate-500">NIK</dt><dd class="font-semibold">{{ $pengajuan->dataUsulan->nik }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Alamat usulan</dt><dd class="font-semibold">{{ $pengajuan->dataUsulan->alamat_lengkap ?? '-' }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Tujuan KK</dt><dd class="font-semibold">{{ $pengajuan->kkTarget?->nomor_kk ?? 'KK baru' }}</dd></div>
                </dl>
            @endif

            @if ($pengajuan->dokumen->isNotEmpty())
                <div class="mt-6">
                    <h2 class="text-lg font-bold">Dokumen Identitas</h2>
                    <ul class="mt-3 divide-y divide-slate-200 rounded-xl border border-slate-200">
                        @foreach ($pengajuan->dokumen as $dokumen)
                            <li class="flex flex-col gap-1 px-4 py-3 text-sm sm:flex-row sm:justify-between">
                                <span class="font-semibold">{{ $dokumen->jenis_dokumen->value }}</span>
                                <span class="text-slate-500">{{ $dokumen->waktu_unggah->format('d/m/Y H:i') }}</span>
                                @if (in_array(auth()->user()?->role_user, [\App\Enums\RoleUser::KetuaRT, \App\Enums\RoleUser::Sekretaris], true))
                                    <a href="{{ route('ketua-rt.pengajuan.dokumen', [$pengajuan->id_pengajuan, $dokumen->id_dokumen]) }}" class="font-semibold text-blue-700 hover:underline">Unduh dokumen</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($pengajuan->revisi->isNotEmpty())
                <div class="mt-6">
                    <h2 class="text-lg font-bold">Riwayat Revisi</h2>
                    <ol class="mt-3 space-y-3">
                        @foreach ($pengajuan->revisi as $revisi)
                            <li class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                                <p class="font-semibold text-amber-900">{{ $revisi->catatan }}</p>
                                <p class="mt-2 text-slate-600">Diajukan {{ $revisi->diajukan_pada->format('d/m/Y H:i') }}</p>
                                @if ($revisi->diselesaikan_pada)
                                    <p class="mt-1 text-slate-600">Diselesaikan {{ $revisi->diselesaikan_pada->format('d/m/Y H:i') }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif

            <a href="{{ route('pendataan.create') }}" class="mt-6 inline-block rounded-lg bg-slate-900 px-5 py-2 font-semibold text-white">Kembali</a>
        </section>
    </main>
</body>
</html>

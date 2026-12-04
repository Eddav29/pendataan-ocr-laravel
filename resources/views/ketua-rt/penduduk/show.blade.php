@extends('layouts.ketua-rt')

@section('title', 'Detail Penduduk')

@section('content')
    <section class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Data Penduduk</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">{{ $penduduk->nama_lengkap }}</h1>
                <p class="mt-1 font-mono text-sm text-[#64748B]">NIK {{ \App\Support\Masker::nik($penduduk->nik) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT)
                    <a href="{{ route('ketua-rt.penduduk.edit', $penduduk) }}" class="inline-flex min-h-10 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white">Edit</a>
                @endif
                <a href="{{ route('ketua-rt.dashboard', ['bagian' => 'penduduk']) }}" class="inline-flex min-h-10 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677]">Kembali</a>
            </div>
        </div>

        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif

        <div class="grid gap-5 md:grid-cols-2">
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="font-bold text-[#1E293B]">Identitas</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-[#64748B]">Nama lengkap</dt><dd class="font-semibold">{{ $penduduk->nama_lengkap }}</dd></div>
                    <div><dt class="text-[#64748B]">Tempat, tanggal lahir</dt><dd class="font-semibold">{{ $penduduk->tempat_lahir }}, {{ $penduduk->tanggal_lahir?->format('d-m-Y') }}</dd></div>
                    <div><dt class="text-[#64748B]">Jenis kelamin</dt><dd class="font-semibold">{{ $penduduk->jenis_kelamin?->value }}</dd></div>
                    <div><dt class="text-[#64748B]">Status perkawinan</dt><dd class="font-semibold">{{ $penduduk->status_perkawinan?->value }}</dd></div>
                    <div><dt class="text-[#64748B]">Golongan darah</dt><dd class="font-semibold">{{ $penduduk->golongan_darah ?: '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Kewarganegaraan</dt><dd class="font-semibold">{{ $penduduk->kewarganegaraan ?: '—' }}</dd></div>
                </dl>
            </section>
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="font-bold text-[#1E293B]">Hunian dan KK</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-[#64748B]">Status hunian</dt><dd class="font-semibold">{{ $penduduk->status_hunian?->value }}</dd></div>
                    <div><dt class="text-[#64748B]">Status dalam KK</dt><dd class="font-semibold">{{ $penduduk->role_kk?->value === 'KepalaKeluarga' ? 'Kepala Keluarga' : ($penduduk->role_kk?->value ?: '—') }}</dd></div>
                    <div><dt class="text-[#64748B]">Nomor KK</dt><dd class="font-mono font-semibold">{{ $penduduk->kartuKeluarga?->nomor_kk ? substr($penduduk->kartuKeluarga->nomor_kk, 0, 4).str_repeat('*', max(0, strlen($penduduk->kartuKeluarga->nomor_kk) - 4)) : '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Wilayah</dt><dd class="font-semibold">{{ $penduduk->kartuKeluarga?->wilayah ? $penduduk->kartuKeluarga->wilayah->nama_jalan.' No. '.$penduduk->kartuKeluarga->wilayah->nomor_rumah : '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Alamat lengkap</dt><dd class="whitespace-pre-line font-semibold">{{ $penduduk->alamat_lengkap ?: '—' }}</dd></div>
                </dl>
            </section>
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm md:col-span-2">
                <h2 class="font-bold text-[#1E293B]">Data dokumen</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div><dt class="text-[#64748B]">NIM</dt><dd class="font-semibold">{{ $penduduk->nim ?: '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Jurusan</dt><dd class="font-semibold">{{ $penduduk->jurusan ?: '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Nomor SIM</dt><dd class="font-semibold">{{ $penduduk->nomor_sim ?: '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Golongan SIM</dt><dd class="font-semibold">{{ $penduduk->golongan_sim ?: '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Pekerjaan</dt><dd class="font-semibold">{{ $penduduk->pekerjaan ?: '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Organisasi/Perusahaan/Universitas</dt><dd class="font-semibold">{{ $penduduk->organisasi_perusahaan ?: '—' }}</dd></div>
                    <div><dt class="text-[#64748B]">Akun terhubung</dt><dd class="font-semibold">{{ $penduduk->user ? 'Ya' : 'Tidak' }}</dd></div>
                </dl>
            </section>
        </div>
    </section>
@endsection

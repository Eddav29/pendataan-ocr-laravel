@extends('layouts.publik')

@section('title', 'Lacak Pengajuan')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <a href="{{ route('beranda') }}" class="text-sm font-bold text-[#0B4677] hover:underline">&larr; Kembali ke beranda</a>

        <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <p class="text-sm font-bold uppercase tracking-wide text-[#0B4677]">Pelacakan aman</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-950">Lacak Pengajuan</h1>

            @if ($errors->any())
                <div data-feedback-error class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('lacak.cari') }}" class="mt-6 grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
                @csrf
                <div>
                    <label for="kode_pengajuan" class="mb-2 block text-sm font-semibold text-slate-700">Kode Pengajuan</label>
                    <input id="kode_pengajuan" name="kode_pengajuan" value="{{ old('kode_pengajuan', $pengajuan?->kode_pengajuan) }}" required maxlength="30" autocomplete="off" spellcheck="false" placeholder="PD-2026-00128" class="min-h-12 w-full rounded-xl border border-slate-300 px-4 uppercase outline-none placeholder:text-slate-400 focus:border-[#0B4677] focus:ring-2 focus:ring-[#0B4677]/20">
                </div>
                <button type="submit" data-cegah-ganda class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">
                    Cari Status
                </button>
            </form>

            @if ($pengajuan)
                <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <p class="text-sm font-semibold text-slate-500">Kode Pengajuan</p>
                    <p class="mt-1 text-xl font-bold text-slate-950">{{ $pengajuan->kode_pengajuan }}</p>
                    <div class="mt-4 rounded-xl border border-[#C7DBEA] bg-[#EAF2F8] p-4">
                        <p class="text-sm font-semibold text-slate-600">Status</p>
                        <p class="mt-1 text-lg font-bold text-[#0B4677]">{{ $pengajuan->status->value }}</p>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            @switch($pengajuan->status->value)
                                @case('Pending')
                                    Pengajuan sedang menunggu proses validasi oleh Ketua RT.
                                    @break
                                @case('Revisi')
                                    Pengajuan Anda memerlukan perbaikan. Silakan periksa catatan validasi dan perbarui data yang diperlukan.
                                    @break
                                @case('Disetujui')
                                    Pengajuan telah disetujui dan akun warga telah diaktifkan.
                                    @break
                                @case('Ditolak')
                                    Pengajuan tidak dapat disetujui. {{ $pengajuan->alasan_penolakan ?: 'Alasan penolakan belum dicatat.' }}
                                    @break
                            @endswitch
                        </p>
                    </div>
                </div>

                @if (! $detailDibuka)
                    <div class="mt-6 border-t border-slate-200 pt-6">
                        <h2 class="text-lg font-bold text-slate-950">Buka Detail Terproteksi</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Masukkan token akses rahasia yang diberikan saat pengajuan dikirim.</p>
                        <form method="POST" action="{{ route('lacak.token') }}" class="mt-4 grid gap-4">
                            @csrf
                            <input type="hidden" name="kode_pengajuan" value="{{ $pengajuan->kode_pengajuan }}">
                            <div>
                                <label for="access_token" class="mb-2 block text-sm font-semibold text-slate-700">Token Akses</label>
                                <input id="access_token" name="access_token" type="password" required minlength="32" maxlength="128" autocomplete="off" spellcheck="false" class="min-h-12 w-full rounded-xl border border-slate-300 px-4 outline-none focus:border-[#0B4677] focus:ring-2 focus:ring-[#0B4677]/20">
                            </div>
                            <button type="submit" data-cegah-ganda class="min-h-12 rounded-xl border border-[#0B4677] px-5 font-bold text-[#0B4677] hover:bg-[#EAF2F8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">
                                Buka Detail
                            </button>
                        </form>
                    </div>
                @else
                    <div class="mt-6 border-t border-slate-200 pt-6">
                        <h2 class="text-lg font-bold text-slate-950">Detail Pengajuan</h2>
                        @if ($pengajuan->dataUsulan)
                            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div><dt class="text-sm text-slate-500">Nama</dt><dd class="mt-1 break-words font-semibold">{{ $pengajuan->dataUsulan->nama_lengkap_usulan }}</dd></div>
                                <div><dt class="text-sm text-slate-500">NIK</dt><dd class="mt-1 font-semibold">{{ $pengajuan->dataUsulan->nik }}</dd></div>
                                <div><dt class="text-sm text-slate-500">Alamat usulan</dt><dd class="mt-1 break-words font-semibold">{{ $pengajuan->dataUsulan->alamat_lengkap ?: '-' }}</dd></div>
                                <div><dt class="text-sm text-slate-500">Tujuan KK</dt><dd class="mt-1 font-semibold">{{ $pengajuan->kkTarget?->nomor_kk ?: 'KK baru' }}</dd></div>
                            </dl>
                        @endif

                        @if ($pengajuan->status->value === 'Revisi')
                            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
                                <p class="font-bold text-amber-900">Catatan Revisi</p>
                                <p class="mt-2 text-sm leading-6 text-amber-900">{{ $pengajuan->catatan_revisi ?: 'Catatan validasi belum tersedia.' }}</p>
                            </div>
                            <form method="POST" action="{{ route('lacak.revisi') }}" class="mt-6 grid gap-4 rounded-xl border border-slate-200 p-5">
                                @csrf
                                <input type="hidden" name="kode_pengajuan" value="{{ $pengajuan->kode_pengajuan }}">
                                <p class="text-sm text-slate-600">Perbarui hanya data yang diminta pada catatan revisi.</p>
                                <label>Token akses
                                    <input type="password" name="access_token" required minlength="32" maxlength="128" autocomplete="off" spellcheck="false" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                </label>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label>Nama lengkap
                                        <input type="text" name="nama_lengkap" value="{{ $pengajuan->dataUsulan?->nama_lengkap_usulan }}" maxlength="150" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                    </label>
                                    <label>Tempat lahir
                                        <input type="text" name="tempat_lahir" value="{{ $pengajuan->dataUsulan?->tempat_lahir_usulan }}" maxlength="100" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                    </label>
                                    <label>Tanggal lahir
                                        <input type="date" name="tanggal_lahir" value="{{ $pengajuan->dataUsulan?->tanggal_lahir_usulan?->format('Y-m-d') }}" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                    </label>
                                    <label>Jenis kelamin
                                        <select name="jenis_kelamin" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                            <option value="Laki-laki" @selected($pengajuan->dataUsulan?->jenis_kelamin_usulan?->value === 'Laki-laki')>Laki-laki</option>
                                            <option value="Perempuan" @selected($pengajuan->dataUsulan?->jenis_kelamin_usulan?->value === 'Perempuan')>Perempuan</option>
                                        </select>
                                    </label>
                                    <label>Status perkawinan
                                        <select name="status_perkawinan" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                            @foreach (['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'] as $statusPerkawinan)
                                                <option @selected($pengajuan->dataUsulan?->status_perkawinan_usulan?->value === $statusPerkawinan)>{{ $statusPerkawinan }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label>Status hunian
                                        <select name="status_hunian" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                            @foreach (['Tetap' => 'Penduduk tetap', 'Kontrak' => 'Kontrak rumah', 'Kos' => 'Kos/kamar'] as $nilai => $label)
                                                <option value="{{ $nilai }}" @selected($pengajuan->dataUsulan?->status_hunian?->value === $nilai)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="sm:col-span-2">Alamat lengkap
                                        <textarea name="alamat_lengkap" maxlength="1000" rows="3" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3">{{ $pengajuan->dataUsulan?->alamat_lengkap }}</textarea>
                                    </label>
                                </div>
                                <button type="submit" data-cegah-ganda class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">Kirim Perbaikan</button>
                            </form>
                        @endif
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection

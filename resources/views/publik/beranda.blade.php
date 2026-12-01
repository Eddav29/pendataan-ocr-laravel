@extends('layouts.publik')

@section('title', __('pendataan.ui.beranda_judul', [], 'id'))

@section('content')
    {{-- Hero Section --}}
    <section class="border-b border-[#E2E8F0] bg-[#FFFFFF]">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[1.15fr_0.85fr] lg:items-center lg:px-8 lg:py-20">
            <div class="min-w-0">
                <p class="inline-flex items-center rounded-full bg-[#F5EBD8] px-3.5 py-1 text-xs font-bold tracking-wide text-[#0B4677]">
                    RT 07 RW 06 • Jatimulyo, Kota Malang
                </p>
                <h1 class="mt-4 max-w-2xl text-balance text-3xl font-bold leading-tight tracking-tight text-[#1E293B] sm:text-4xl lg:text-5xl">
                    Pendataan warga berdomisili yang tertata, cepat, dan aman.
                </h1>
                <p class="mt-4 max-w-xl text-pretty text-base leading-7 text-[#64748B] sm:text-lg">
                    Ajukan pendataan identitas secara mandiri dengan bantuan pembacaan dokumen KTP, SIM, atau KTM, lalu pantau validasi Ketua RT secara transparan.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a
                        href="{{ route('pendataan-otomatis.create') }}"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl bg-[#0B4677] px-6 py-3 text-sm font-bold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2"
                    >
                        Pendataan Otomatis
                    </a>
                    <a
                        href="{{ route('lacak.index') }}"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl border border-[#E2E8F0] bg-white px-6 py-3 text-sm font-bold text-[#0B4677] transition-colors hover:border-[#0B4677] hover:bg-[#EAF2F8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2"
                    >
                        Lacak Pengajuan
                    </a>
                </div>
            </div>

            <div class="rounded-2xl border border-[#E2E8F0] bg-[#EAF2F8] p-5 sm:p-6">
                <div class="rounded-xl border border-[#E2E8F0] bg-white p-5">
                    <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Ringkasan Proses</p>
                            <p class="mt-1 text-base font-bold text-[#1E293B]">Pendaftaran Warga Baru</p>
                        </div>
                        <span class="rounded-full bg-[#F5EBD8] px-3 py-1 text-xs font-bold text-[#0B4677]">3 Langkah</span>
                    </div>
                    <ol class="mt-4 space-y-3 text-sm text-[#1E293B]">
                        <li class="flex items-start gap-3">
                            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-[#0B4677] text-xs font-bold text-white">1</span>
                            <span>Pilih alamat domisili dan Kartu Keluarga tujuan atau ajukan KK baru.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-[#F5EBD8] text-xs font-bold text-[#0B4677]">2</span>
                            <span>Unggah KTP, SIM, atau KTM Polinema lalu periksa hasil ekstraksi OCR.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="grid size-6 shrink-0 place-items-center rounded-full border border-[#E2E8F0] bg-white text-xs font-bold text-[#64748B]">3</span>
                            <span>Ketua RT memvalidasi pengajuan sebelum akun warga diaktifkan.</span>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- Alur Pendataan --}}
    <section id="alur-pendataan" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Alur Pendataan</p>
            <h2 class="mt-2 text-balance text-2xl font-bold text-[#1E293B] sm:text-3xl">
                Tahapan pengajuan hingga akun aktif
            </h2>
            <p class="mt-2 text-sm leading-6 text-[#64748B] sm:text-base">
                Setiap data pengajuan diperiksa lebih dulu oleh Ketua RT sebelum masuk ke daftar penduduk resmi.
            </p>
        </div>

        <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <li class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-[#EAF2F8] text-xs font-bold tabular-nums text-[#0B4677]">01</span>
                <h3 class="mt-4 text-base font-bold text-[#1E293B]">Pilih Alamat &amp; KK</h3>
                <p class="mt-1.5 text-sm leading-6 text-[#64748B]">Tentukan alamat tempat tinggal dan pilih bergabung dengan KK tersedia atau membuat KK baru.</p>
            </li>
            <li class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-[#F5EBD8] text-xs font-bold tabular-nums text-[#0B4677]">02</span>
                <h3 class="mt-4 text-base font-bold text-[#1E293B]">Unggah Dokumen</h3>
                <p class="mt-1.5 text-sm leading-6 text-[#64748B]">Pilih KTP, SIM, atau KTM Polinema untuk dibaca otomatis oleh layanan OCR.</p>
            </li>
            <li class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-[#EAF2F8] text-xs font-bold tabular-nums text-[#0B4677]">03</span>
                <h3 class="mt-4 text-base font-bold text-[#1E293B]">Periksa &amp; Kirim</h3>
                <p class="mt-1.5 text-sm leading-6 text-[#64748B]">Koreksi bila ada hasil OCR yang belum tepat, lengkapi akun, lalu simpan kode pengajuan.</p>
            </li>
            <li class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-[#F5EBD8] text-xs font-bold tabular-nums text-[#0B4677]">04</span>
                <h3 class="mt-4 text-base font-bold text-[#1E293B]">Validasi Ketua RT</h3>
                <p class="mt-1.5 text-sm leading-6 text-[#64748B]">Ketua RT meninjau kelengkapan data. Akun warga aktif setelah pengajuan disetujui.</p>
            </li>
        </ol>
    </section>

    {{-- Fitur Pelacakan Pengajuan --}}
    <section id="lacak-pengajuan" class="border-y border-[#E2E8F0] bg-[#EAF2F8]/50">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[0.9fr_1.1fr] lg:items-center lg:px-8">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Pelacakan Pengajuan</p>
                <h2 class="mt-2 text-balance text-2xl font-bold text-[#1E293B] sm:text-3xl">
                    Pantau status tanpa perlu login
                </h2>
                <p class="mt-2 text-sm leading-6 text-[#64748B] sm:text-base">
                    Masukkan kode pengajuan untuk melihat status terkini. Data sensitif seperti NIK dan dokumen identitas tetap terlindungi.
                </p>
            </div>

            <form method="POST" action="{{ route('lacak.cari') }}" class="rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:flex sm:items-end sm:gap-3 sm:p-5">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="kode-pengajuan" class="mb-2 block text-sm font-semibold text-[#1E293B]">Kode Pengajuan</label>
                    <input
                        id="kode-pengajuan"
                        name="kode_pengajuan"
                        type="text"
                        required
                        maxlength="30"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="Contoh: PD-2026-00128…"
                        class="min-h-12 w-full rounded-xl border border-[#E2E8F0] bg-white px-4 text-sm text-[#1E293B] placeholder:text-[#64748B] focus-visible:border-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]/20"
                    >
                </div>
                <button
                    type="submit"
                    data-cegah-ganda
                    class="mt-3 min-h-12 w-full rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2 sm:mt-0 sm:w-auto"
                >
                    Cari Status
                </button>
            </form>
        </div>
    </section>

    {{-- Manfaat Sistem --}}
    <section id="manfaat" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Manfaat Sistem</p>
            <h2 class="mt-2 text-balance text-2xl font-bold text-[#1E293B] sm:text-3xl">
                Dirancang untuk kenyamanan warga dan pengurus RT
            </h2>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-3">
            <article class="border-t-2 border-[#0B4677] pt-4">
                <h3 class="text-base font-bold text-[#1E293B]">Pengisian Lebih Ringkas</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">
                    Ekstraksi OCR membantu mengisi kolom formulir dari foto KTP, SIM, atau KTM Polinema sehingga meminimalkan ketik ulang.
                </p>
            </article>
            <article class="border-t-2 border-[#E2E8F0] pt-4">
                <h3 class="text-base font-bold text-[#1E293B]">Privasi Terjaga</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">
                    Dokumen disimpan secara privat dan halaman pelacakan publik hanya menampilkan informasi status yang aman.
                </p>
            </article>
            <article class="border-t-2 border-[#E2E8F0] pt-4">
                <h3 class="text-base font-bold text-[#1E293B]">Revisi Terstruktur</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">
                    Jika Ketua RT meminta perbaikan, warga dapat meninjau catatan revisi melalui token khusus dan mengirim ulang pengajuan.
                </p>
            </article>
        </div>
    </section>
@endsection

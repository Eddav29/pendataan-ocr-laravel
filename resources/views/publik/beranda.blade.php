@extends('layouts.publik')

@section('title', __('pendataan.ui.beranda_judul', [], 'id'))

@section('content')
    {{-- Hero --}}
    <section class="border-b border-[#E2E8F0] bg-white">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[1.08fr_0.92fr] lg:items-center lg:px-8 lg:py-20">
            <div class="min-w-0">
                <p class="inline-flex min-h-8 items-center rounded-full bg-[#F5EBD8] px-3.5 py-1 text-xs font-bold tracking-wide text-[#0B4677]">
                    RT 07 RW 06 • Jatimulyo, Kota Malang
                </p>
                <h1 class="mt-5 max-w-2xl text-balance text-3xl font-bold leading-tight tracking-tight text-[#1E293B] sm:text-5xl lg:text-6xl">
                    Pendataan warga yang lebih mudah.
                </h1>
                <p class="mt-5 max-w-xl text-pretty text-base leading-7 text-[#64748B] sm:text-lg sm:leading-8">
                    Ajukan pendataan identitas secara mandiri, periksa hasil pembacaan dokumen, dan pantau validasi Ketua RT dengan langkah yang jelas.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a
                        href="{{ route('pendataan-otomatis.create') }}"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl bg-[#0B4677] px-6 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2"
                    >
                        Mulai Pendataan
                    </a>
                    <a
                        href="{{ route('lacak.index') }}"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl border border-[#CBD5E1] bg-white px-6 py-3 text-sm font-bold text-[#0B4677] transition-colors hover:border-[#0B4677] hover:bg-[#EAF2F8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2"
                    >
                        Lacak Pengajuan
                    </a>
                </div>

                <p class="mt-5 flex items-center gap-2 text-sm text-[#64748B]">
                    <x-ui.ikon nama="shield-check" kelas="size-5 text-[#0B4677]" />
                    Data diperiksa oleh Ketua RT sebelum menjadi data penduduk resmi.
                </p>
            </div>

            <div class="rounded-3xl bg-[#F5EBD8] p-4 sm:p-6">
                <div class="rounded-2xl border border-[#E8D9BC] bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] pb-5">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#64748B]">Cara kerja</p>
                            <h2 class="mt-2 text-xl font-bold text-[#1E293B]">Tiga langkah sederhana</h2>
                        </div>
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#0B4677] text-sm font-bold text-white" aria-hidden="true">3</span>
                    </div>
                    <ol class="mt-5 space-y-5">
                        <li class="flex items-start gap-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#0B4677] text-sm font-bold text-white">1</span>
                            <div>
                                <h3 class="text-base font-bold text-[#1E293B]">Pilih alamat dan KK</h3>
                                <p class="mt-1 text-sm leading-6 text-[#64748B]">Tentukan alamat domisili dan keluarga tujuan.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#F5EBD8] text-sm font-bold text-[#0B4677]">2</span>
                            <div>
                                <h3 class="text-base font-bold text-[#1E293B]">Unggah dokumen</h3>
                                <p class="mt-1 text-sm leading-6 text-[#64748B]">Gunakan KTP, SIM, atau KTM sesuai kebutuhan.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full border-2 border-[#CBD5E1] bg-white text-sm font-bold text-[#64748B]">3</span>
                            <div>
                                <h3 class="text-base font-bold text-[#1E293B]">Periksa dan tunggu validasi</h3>
                                <p class="mt-1 text-sm leading-6 text-[#64748B]">Koreksi hasilnya, kirim pengajuan, lalu pantau statusnya.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- Alur Pendataan --}}
    <section id="alur-pendataan" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#0B4677]">Alur Pendataan</p>
            <h2 class="mt-3 text-balance text-2xl font-bold text-[#1E293B] sm:text-3xl">
                Dari pengajuan sampai akun aktif
            </h2>
            <p class="mt-3 text-base leading-7 text-[#64748B]">
                Setiap pengajuan diperiksa lebih dulu oleh Ketua RT agar data yang masuk tetap tertib dan dapat dipertanggungjawabkan.
            </p>
        </div>

        <ol class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <li class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                <span class="text-3xl font-bold tabular-nums text-[#0B4677]">01</span>
                <h3 class="mt-5 text-base font-bold text-[#1E293B]">Pilih alamat dan KK</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">Tentukan alamat tempat tinggal dan pilih KK tersedia atau ajukan KK baru.</p>
            </li>
            <li class="rounded-2xl border border-[#E8D9BC] bg-[#F5EBD8]/55 p-5 shadow-sm transition-shadow hover:shadow-md">
                <span class="text-3xl font-bold tabular-nums text-[#0B4677]">02</span>
                <h3 class="mt-5 text-base font-bold text-[#1E293B]">Unggah dokumen</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">Pilih KTP, SIM, atau KTM untuk dibaca otomatis oleh layanan OCR.</p>
            </li>
            <li class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                <span class="text-3xl font-bold tabular-nums text-[#0B4677]">03</span>
                <h3 class="mt-5 text-base font-bold text-[#1E293B]">Periksa dan kirim</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">Koreksi hasil OCR bila perlu, lengkapi data, lalu simpan kode pengajuan.</p>
            </li>
            <li class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                <span class="text-3xl font-bold tabular-nums text-[#0B4677]">04</span>
                <h3 class="mt-5 text-base font-bold text-[#1E293B]">Validasi Ketua RT</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">Ketua RT meninjau kelengkapan data sebelum akun warga diaktifkan.</p>
            </li>
        </ol>
    </section>

    {{-- Pelacakan Pengajuan --}}
    <section id="lacak-pengajuan" class="border-y border-[#E2E8F0] bg-[#EAF2F8]/55">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[0.9fr_1.1fr] lg:items-center lg:px-8">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#0B4677]">Pelacakan Pengajuan</p>
                <h2 class="mt-3 text-balance text-2xl font-bold text-[#1E293B] sm:text-3xl">
                    Pantau pengajuan tanpa perlu login
                </h2>
                <p class="mt-3 text-base leading-7 text-[#64748B]">
                    Masukkan kode pengajuan untuk melihat status terkini. Informasi sensitif seperti NIK dan dokumen identitas tetap terlindungi.
                </p>
            </div>

            <form method="POST" action="{{ route('lacak.cari') }}" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:flex sm:items-end sm:gap-3 sm:p-6">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="kode-pengajuan" class="mb-2 block text-sm font-bold text-[#1E293B]">Kode Pengajuan</label>
                    <input
                        id="kode-pengajuan"
                        name="kode_pengajuan"
                        type="text"
                        required
                        maxlength="30"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="Contoh: PD-2026-00128…"
                        class="min-h-12 w-full rounded-xl border border-[#CBD5E1] bg-white px-4 text-base text-[#1E293B] placeholder:text-[#64748B] focus-visible:border-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]/20"
                    >
                </div>
                <button
                    type="submit"
                    data-cegah-ganda
                    class="mt-3 inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2 sm:mt-0 sm:w-auto"
                >
                    Cari Status
                </button>
            </form>
        </div>
    </section>

    {{-- Manfaat Sistem --}}
    <section id="manfaat" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#0B4677]">Manfaat Sistem</p>
            <h2 class="mt-3 text-balance text-2xl font-bold text-[#1E293B] sm:text-3xl">
                Nyaman untuk warga, membantu pengurus RT
            </h2>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-3">
            <article class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <span class="grid size-10 place-items-center rounded-xl bg-[#EAF2F8] text-[#0B4677]" aria-hidden="true"><x-ui.ikon nama="file-text" kelas="size-5" /></span>
                <h3 class="mt-5 text-base font-bold text-[#1E293B]">Pengisian lebih ringkas</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">Ekstraksi OCR membantu mengisi kolom formulir dari foto dokumen sehingga mengurangi ketik ulang.</p>
            </article>
            <article class="rounded-2xl border border-[#E8D9BC] bg-[#F5EBD8]/55 p-5 shadow-sm">
                <span class="grid size-10 place-items-center rounded-xl bg-white text-[#0B4677]" aria-hidden="true"><x-ui.ikon nama="shield-check" kelas="size-5" /></span>
                <h3 class="mt-5 text-base font-bold text-[#1E293B]">Privasi lebih terjaga</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">Dokumen disimpan secara privat dan halaman pelacakan hanya menampilkan status yang aman.</p>
            </article>
            <article class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <span class="grid size-10 place-items-center rounded-xl bg-[#EAF2F8] text-[#0B4677]" aria-hidden="true"><x-ui.ikon nama="clipboard-check" kelas="size-5" /></span>
                <h3 class="mt-5 text-base font-bold text-[#1E293B]">Revisi lebih jelas</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">Jika perlu perbaikan, warga dapat melihat catatan revisi dan mengirim ulang pengajuan.</p>
            </article>
        </div>
    </section>
@endsection

@extends('layouts.publik')

@section('title', __('pendataan.ui.beranda_judul', [], 'id'))

@section('content')
    <section class="border-b border-slate-100">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1.1fr_.9fr] lg:items-center lg:px-8">
            <div>
                <p class="mb-4 inline-flex rounded-full bg-[#F5EBD8] px-3 py-1 text-sm font-bold text-[#0B4677]">Pelayanan digital RT 07</p>
                <h1 class="max-w-3xl text-balance text-4xl font-bold leading-tight tracking-tight text-slate-950 sm:text-5xl">
                    Pendataan warga lebih cepat, teratur, dan transparan.
                </h1>
                <p class="mt-5 max-w-2xl text-pretty text-lg leading-8 text-slate-600">
                    Ajukan pendataan identitas secara mandiri, unggah dokumen untuk bantuan OCR, lalu pantau hasil validasi Ketua RT dari satu halaman.
                </p>
                <div class="mt-8 grid gap-3 sm:flex">
                    <a href="{{ route('pendataan-otomatis.create') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-[#0B4677] px-5 py-3 font-bold text-white shadow-sm transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">
                        Pendataan Otomatis
                    </a>
                    <a href="{{ route('lacak.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 font-bold text-[#0B4677] transition-colors hover:border-[#0B4677] hover:bg-[#EAF2F8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">
                        Lacak Pengajuan
                    </a>
                </div>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-[#EAF2F8] p-5 sm:p-8">
                <div class="grid gap-4">
                    <div class="rounded-2xl border border-white bg-white p-5 shadow-sm">
                        <p class="text-sm font-semibold text-slate-500">Status pengajuan</p>
                        <div class="mt-3 flex items-center justify-between gap-4">
                            <p class="font-bold text-slate-900">Menunggu validasi</p>
                            <span class="rounded-full bg-[#F5EBD8] px-3 py-1 text-xs font-bold text-[#0B4677]">Sedang diproses</span>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-white bg-white p-5 shadow-sm">
                        <p class="text-sm font-semibold text-slate-500">Alur pengajuan</p>
                        <ol class="mt-4 grid gap-3 text-sm">
                            <li class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full bg-[#0B4677] font-bold text-white">1</span><span>Isi dan unggah identitas</span></li>
                            <li class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full bg-[#F5EBD8] font-bold text-[#0B4677]">2</span><span>Ketua RT memvalidasi</span></li>
                            <li class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full border border-slate-300 font-bold text-slate-600">3</span><span>Akun warga diaktifkan</span></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-8 md:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 p-6">
                <span class="grid size-10 place-items-center rounded-xl bg-[#EAF2F8] text-lg font-bold text-[#0B4677]" aria-hidden="true">01</span>
                <h2 class="mt-5 text-xl font-bold text-slate-950">Data tertata</h2>
                <p class="mt-2 leading-7 text-slate-600">Pilih alamat dan keluarga tujuan sebelum melengkapi data identitas.</p>
            </article>
            <article class="rounded-2xl border border-slate-200 p-6">
                <span class="grid size-10 place-items-center rounded-xl bg-[#F5EBD8] text-lg font-bold text-[#0B4677]" aria-hidden="true">02</span>
                <h2 class="mt-5 text-xl font-bold text-slate-950">Bantuan OCR</h2>
                <p class="mt-2 leading-7 text-slate-600">Unggah KTP, SIM, atau KTM lalu periksa kembali setiap saran hasil pembacaan.</p>
            </article>
            <article class="rounded-2xl border border-slate-200 p-6">
                <span class="grid size-10 place-items-center rounded-xl bg-slate-100 text-lg font-bold text-slate-700" aria-hidden="true">03</span>
                <h2 class="mt-5 text-xl font-bold text-slate-950">Proses dapat dilacak</h2>
                <p class="mt-2 leading-7 text-slate-600">Gunakan kode pengajuan untuk melihat status serta permintaan perbaikan.</p>
            </article>
        </div>
    </section>

    <section id="lacak-pengajuan" class="border-y border-slate-200 bg-slate-50">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-14 sm:px-6 lg:grid-cols-[.8fr_1.2fr] lg:items-center lg:px-8">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-[#0B4677]">Pelacakan pengajuan</p>
                <h2 class="mt-3 text-3xl font-bold text-slate-950">Sudah mengirim pengajuan?</h2>
                <p class="mt-3 leading-7 text-slate-600">Masukkan kode pengajuan untuk melihat status tanpa menampilkan data pribadi secara umum.</p>
            </div>
            <form method="POST" action="{{ route('lacak.cari') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex sm:items-end sm:gap-3">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="kode-pengajuan" class="mb-2 block text-sm font-semibold text-slate-700">Kode Pengajuan</label>
                    <input id="kode-pengajuan" name="kode_pengajuan" type="text" required maxlength="30" autocomplete="off" placeholder="Contoh: PD-2026-00128" class="min-h-12 w-full rounded-xl border border-slate-300 px-4 text-slate-950 outline-none placeholder:text-slate-400 focus:border-[#0B4677] focus:ring-2 focus:ring-[#0B4677]/20">
                </div>
                <button type="submit" class="mt-3 min-h-12 w-full rounded-xl bg-[#0B4677] px-5 font-bold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2 sm:mt-0 sm:w-auto">
                    Cari Status
                </button>
            </form>
        </div>
    </section>
@endsection

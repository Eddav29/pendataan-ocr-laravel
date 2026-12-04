@extends('layouts.ketua-rt')

@section('title', 'Detail Akun')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Detail Akun</h1>
                <p class="mt-1 text-sm text-[#64748B]">Informasi akun bersifat hanya-baca.</p>
            </div>
            <a href="{{ route('ketua-rt.akun.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677]">Kembali ke direktori</a>
        </div>

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 sm:p-6">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-[#64748B]">Nama akun</dt><dd class="mt-1 font-semibold text-[#1E293B]">{{ $akun->nama }}</dd></div>
                <div><dt class="text-[#64748B]">Email</dt><dd class="mt-1 break-all font-semibold text-[#1E293B]">{{ $akun->email }}</dd></div>
                <div><dt class="text-[#64748B]">Role</dt><dd class="mt-1 font-semibold text-[#1E293B]">{{ $akun->role_user->value }}</dd></div>
                <div><dt class="text-[#64748B]">Status akun</dt><dd class="mt-1 font-semibold text-[#1E293B]">{{ $labelStatus }}</dd></div>
                <div><dt class="text-[#64748B]">Terdaftar</dt><dd class="mt-1 font-semibold text-[#1E293B]">{{ $akun->created_at?->format('d-m-Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-[#64748B]">Terakhir diperbarui</dt><dd class="mt-1 font-semibold text-[#1E293B]">{{ $akun->updated_at?->format('d-m-Y H:i') ?? '—' }}</dd></div>
                <div class="sm:col-span-2">
                    <dt class="text-[#64748B]">Data Penduduk terhubung</dt>
                    <dd class="mt-1 font-semibold text-[#1E293B]">
                        @if ($akun->penduduk)
                            @if ($akun->penduduk->trashed())
                                {{ $akun->penduduk->nama_lengkap }} <span class="font-normal text-amber-700">(data Penduduk diarsipkan)</span>
                            @else
                                <a href="{{ route('ketua-rt.penduduk.show', $akun->penduduk->id_penduduk) }}" class="text-[#0B4677] hover:underline">{{ $akun->penduduk->nama_lengkap }}</a>
                            @endif
                        @else
                            Belum terhubung
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <p class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">Aktivasi akun mengikuti persetujuan Pengajuan Pendataan. Pengaturan atau reset kata sandi dilakukan pemilik akun melalui alur lupa kata sandi yang tersedia.</p>
    </section>
@endsection

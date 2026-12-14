@extends('layouts.ketua-rt')

@section('title', 'Detail Akun')

@section('content')
    @php($sekretaris = $akun->role_user === \App\Enums\RoleUser::Sekretaris)

    <section class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Detail Akun</h1>
                <p class="mt-1 text-sm text-[#64748B]">Informasi akun dan tindakan administratif yang tersedia.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('ketua-rt.akun.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677]">Kembali ke daftar</a>
                <a href="{{ route('ketua-rt.akun.edit', $akun->id_user) }}" class="inline-flex min-h-10 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white">Edit akun</a>
            </div>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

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

        @if ($sekretaris)
            <p class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
                Akun Sekretaris hanya dapat diubah nama dan emailnya di halaman ini. Pencabutan akses Sekretaris dilakukan melalui halaman
                <a href="{{ route('ketua-rt.sekretaris.index') }}" class="font-semibold underline">Manajemen Sekretaris</a>.
            </p>
        @else
            <section id="hapus" class="space-y-3 rounded-2xl border border-red-200 bg-red-50/50 p-5">
                <div>
                    <h2 class="font-bold text-red-800">Hapus akun</h2>
                    <p class="mt-1 text-sm text-red-800">Akun dengan riwayat pengajuan atau layanan tidak dapat dihapus; nonaktifkan akun tersebut melalui halaman Edit. Tindakan ini permanen.</p>
                </div>
                <form method="POST" action="{{ route('ketua-rt.akun.destroy', $akun->id_user) }}" class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                    @csrf
                    @method('DELETE')
                    <label class="text-sm font-semibold text-red-800">Konfirmasi kata sandi Ketua RT
                        <input type="password" name="kata_sandi_saat_ini" required autocomplete="current-password" class="mt-1 min-h-11 w-full rounded-xl border border-red-200 bg-white px-3 text-sm">
                        @error('kata_sandi_saat_ini')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                        @error('akun')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <button type="submit" class="min-h-11 rounded-xl bg-red-700 px-5 text-sm font-bold text-white">Hapus akun</button>
                </form>
            </section>
        @endif
    </section>
@endsection

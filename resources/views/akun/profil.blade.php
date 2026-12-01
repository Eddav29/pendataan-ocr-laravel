@extends($layout)

@section('title', 'Profil Akun')

@section('content')
    <section class="mx-auto w-full max-w-4xl space-y-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Pengaturan akun</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Profil Akun</h1>
            <p class="mt-1 text-sm text-[#64748B]">Kelola informasi akun dan keamanan tanpa mengubah data resmi Penduduk.</p>
        </div>

        @if (session('status'))
            <x-ui.alert tipe="sukses">{{ session('status') }}</x-ui.alert>
        @endif
        @if ($errors->any())
            <x-ui.alert tipe="galat">
                <p class="font-semibold">Periksa kembali isian berikut:</p>
                <ul class="mt-2 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.25fr)_minmax(18rem,.75fr)]">
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="judul-informasi-profil">
                <div class="flex items-center gap-4 border-b border-[#E2E8F0] pb-5">
                    <div class="grid size-16 shrink-0 place-items-center rounded-2xl bg-[#0B4677] text-xl font-bold text-white" aria-label="Avatar {{ $user->nama }}">
                        {{ mb_strtoupper(mb_substr($user->nama, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h2 id="judul-informasi-profil" class="truncate text-lg font-bold text-[#1E293B]">{{ $user->nama }}</h2>
                        <p class="mt-1 text-sm text-[#64748B]">{{ $user->role_user?->value ?? 'Pengguna' }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('akun.profil.perbarui') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="nama" class="mb-1.5 block text-sm font-semibold text-[#1E293B]">Nama akun</label>
                        <input id="nama" name="nama" value="{{ old('nama', $user->nama) }}" required maxlength="150" autocomplete="name" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm focus:border-[#0B4677] focus:outline-none focus:ring-2 focus:ring-[#0B4677]/20">
                        @error('nama')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-[#1E293B]">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="191" autocomplete="email" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm focus:border-[#0B4677] focus:outline-none focus:ring-2 focus:ring-[#0B4677]/20">
                        @error('email')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="telepon" class="mb-1.5 block text-sm font-semibold text-[#64748B]">Nomor telepon</label>
                        <input id="telepon" type="text" value="Belum tersedia pada skema akun" disabled class="min-h-11 w-full cursor-not-allowed rounded-xl border border-[#E2E8F0] bg-slate-50 px-3 text-sm text-[#64748B]">
                        <p class="mt-1 text-xs text-[#64748B]">Nomor telepon belum didukung oleh kolom akun yang tersedia.</p>
                    </div>
                    <button type="submit" data-cegah-ganda class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">Simpan profil</button>
                </form>
            </section>

            <aside class="space-y-5">
                <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm" aria-labelledby="judul-status-akun">
                    <h2 id="judul-status-akun" class="font-bold text-[#1E293B]">Informasi akun</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3"><dt class="text-[#64748B]">Status</dt><dd class="font-semibold text-[#1E293B]">{{ $user->status_aktif?->value ?? '—' }}</dd></div>
                        <div class="flex items-center justify-between gap-3"><dt class="text-[#64748B]">Terdaftar</dt><dd class="font-semibold text-[#1E293B]">{{ $user->created_at?->format('d-m-Y') ?? '—' }}</dd></div>
                    </dl>
                    @if ($user->role_user === \App\Enums\RoleUser::Warga && $user->id_penduduk)
                        <a href="{{ route('warga.dashboard', ['bagian' => 'profil']) }}" class="mt-5 inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-[#0B4677] px-4 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Lihat ringkasan Penduduk</a>
                    @endif
                </section>
            </aside>
        </div>

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="judul-keamanan-akun">
            <div class="mb-5"><h2 id="judul-keamanan-akun" class="text-lg font-bold text-[#1E293B]">Keamanan akun</h2><p class="mt-1 text-sm text-[#64748B]">Verifikasi password saat ini sebelum menggantinya.</p></div>
            <form method="POST" action="{{ route('akun.kata-sandi.perbarui') }}" class="grid gap-4 md:grid-cols-3">
                @csrf
                @method('PUT')
                <div><label for="kata_sandi_saat_ini" class="mb-1.5 block text-sm font-semibold">Password saat ini</label><input id="kata_sandi_saat_ini" name="kata_sandi_saat_ini" type="password" required autocomplete="current-password" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></div>
                <div><label for="password" class="mb-1.5 block text-sm font-semibold">Password baru</label><input id="password" name="password" type="password" required autocomplete="new-password" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"><p class="mt-1 text-xs text-[#64748B]">Gunakan password kuat sesuai kebijakan aplikasi.</p></div>
                <div><label for="password_confirmation" class="mb-1.5 block text-sm font-semibold">Konfirmasi password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></div>
                <div class="md:col-span-3"><button type="submit" data-cegah-ganda class="min-h-11 rounded-xl border border-[#0B4677] px-5 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Ubah password</button></div>
            </form>
        </section>
    </section>
@endsection

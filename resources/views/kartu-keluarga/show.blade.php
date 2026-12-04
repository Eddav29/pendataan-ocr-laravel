@extends(in_array(auth()->user()?->role_user, [\App\Enums\RoleUser::KetuaRT, \App\Enums\RoleUser::Sekretaris], true) ? 'layouts.ketua-rt' : 'layouts.warga')

@section('title', 'Detail Kartu Keluarga')

@section('content')
    @php($isKetua = auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT)
    @php($isSecretaryAdminView = auth()->user()?->role_user === \App\Enums\RoleUser::Sekretaris && ($isAdminView ?? false))
    @php($isArchived = $isArchived ?? false)
    <section class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[#E2E8F0] pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Kartu Keluarga</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">{{ $kartuKeluarga->nomor_kk ?: 'Nomor KK belum ditetapkan' }}</h1>
                <p class="mt-1 text-sm text-[#64748B]">
                    @if ($kartuKeluarga->wilayah)
                        {{ $kartuKeluarga->wilayah->nama_jalan }} No. {{ $kartuKeluarga->wilayah->nomor_rumah }},
                        RT {{ $kartuKeluarga->wilayah->rt }} / RW {{ $kartuKeluarga->wilayah->rw }}
                    @endif
                </p>
            </div>
            @if ($isArchived)
                <a href="{{ route('ketua-rt.kk.arsip') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-bold text-[#0B4677]">Kembali ke arsip</a>
            @elseif ($isKetua)
                <a href="{{ route('ketua-rt.kk.anggota.create', $kartuKeluarga) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">
                    Tambah Anggota
                </a>
            @elseif (! $isSecretaryAdminView)
                <a href="{{ route('warga.kk.anggota.create', $kartuKeluarga) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">
                    Ajukan Anggota Baru
                </a>
            @endif
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm font-semibold text-green-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($isArchived)
            <section class="rounded-xl border border-slate-300 bg-slate-50 p-4 text-sm text-slate-800">
                <h2 class="font-bold">KK diarsipkan</h2>
                <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                    <div><dt class="text-slate-600">Alasan</dt><dd class="font-semibold">{{ ['salah_input' => 'Salah input', 'kk_ganda' => 'KK ganda', 'lainnya' => 'Lainnya'][$kartuKeluarga->deletion_reason] ?? '—' }}</dd></div>
                    <div><dt class="text-slate-600">Tanggal arsip</dt><dd class="font-semibold">{{ $kartuKeluarga->deleted_at?->format('d-m-Y H:i') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-600">Diarsipkan oleh</dt><dd class="font-semibold">{{ $kartuKeluarga->deletedBy?->nama ?? 'Akun tidak tersedia' }}</dd></div>
                    @if ($kartuKeluarga->deletion_note)<div class="sm:col-span-2"><dt class="text-slate-600">Catatan</dt><dd class="whitespace-pre-line font-semibold">{{ $kartuKeluarga->deletion_note }}</dd></div>@endif
                </dl>
            </section>
        @elseif ($kartuKeluarga->nomor_kk === null)
            <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Nomor KK belum tercatat. Warga yang terhubung ke KK ini akan diminta menyampaikan nomornya kepada Ketua RT.</div>
        @endif

        @if ($isKetua && ! $isArchived)
            <section class="grid gap-4 lg:grid-cols-2">
                <form method="POST" action="{{ route('ketua-rt.kk.nomor.update', $kartuKeluarga->id_kk) }}" class="space-y-3 rounded-xl border border-[#E2E8F0] bg-white p-4">
                    @csrf
                    @method('PUT')
                    <h2 class="font-bold text-[#1E293B]">Koreksi nomor KK</h2>
                    <label class="block text-sm font-semibold">Nomor KK <span class="font-normal text-[#64748B]">(boleh dikosongkan)</span>
                        <input name="nomor_kk" inputmode="numeric" maxlength="16" value="{{ old('nomor_kk', $kartuKeluarga->nomor_kk) }}" class="mt-1 min-h-10 w-full rounded-lg border border-[#E2E8F0] px-3">
                    </label>
                    @error('nomor_kk')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <label class="block text-sm font-semibold">Alasan koreksi
                        <textarea name="alasan_perubahan" required maxlength="500" rows="2" class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2">{{ old('alasan_perubahan') }}</textarea>
                    </label>
                    @error('alasan_perubahan')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <button type="submit" class="min-h-10 rounded-lg border border-[#0B4677] px-4 text-sm font-bold text-[#0B4677]">Simpan nomor</button>
                </form>

                <form method="POST" action="{{ route('ketua-rt.kk.archive', $kartuKeluarga->id_kk) }}" class="space-y-3 rounded-xl border border-red-200 bg-white p-4" onsubmit="return confirm('Arsipkan KK ini? Data tidak dihapus permanen.')">
                    @csrf
                    @method('DELETE')
                    <h2 class="font-bold text-red-800">Arsipkan KK kosong</h2>
                    <p class="text-sm text-[#64748B]">KK dengan anggota aktif atau pengajuan berjalan tidak dapat diarsipkan. Arsip tidak dapat dipulihkan melalui aplikasi.</p>
                    <label class="block text-sm font-semibold">Alasan
                        <select name="alasan_arsip" required class="mt-1 min-h-10 w-full rounded-lg border border-[#E2E8F0] bg-white px-3">
                            <option value="">Pilih alasan</option>
                            <option value="salah_input" @selected(old('alasan_arsip') === 'salah_input')>Salah input</option>
                            <option value="kk_ganda" @selected(old('alasan_arsip') === 'kk_ganda')>KK ganda</option>
                            <option value="lainnya" @selected(old('alasan_arsip') === 'lainnya')>Lainnya</option>
                        </select>
                    </label>
                    @error('alasan_arsip')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <label class="block text-sm font-semibold">Catatan <span class="font-normal text-[#64748B]">(wajib jika alasan lainnya)</span>
                        <textarea name="catatan_arsip" maxlength="500" rows="2" class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2">{{ old('catatan_arsip') }}</textarea>
                    </label>
                    @error('catatan_arsip')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <label class="block text-sm font-semibold">Konfirmasi kata sandi
                        <input type="password" name="kata_sandi_saat_ini" required autocomplete="current-password" class="mt-1 min-h-10 w-full rounded-lg border border-[#E2E8F0] px-3">
                    </label>
                    @error('kata_sandi_saat_ini')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    @error('kartu_keluarga')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <button type="submit" class="min-h-10 rounded-lg bg-red-700 px-4 text-sm font-bold text-white">Arsipkan KK</button>
                </form>
            </section>
        @endif

        <section aria-labelledby="anggota-kk" class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
            <div class="border-b border-[#E2E8F0] px-5 py-4">
                <h2 id="anggota-kk" class="font-bold text-[#1E293B]">Anggota Keluarga ({{ $kartuKeluarga->anggota->count() }})</h2>
            </div>
            <div class="divide-y divide-[#E2E8F0]">
                @forelse ($kartuKeluarga->anggota as $anggota)
                    <article class="p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="font-bold text-[#1E293B]">{{ $anggota->nama_lengkap }}</p>
                                <p class="mt-1 font-mono text-sm text-[#64748B]">{{ \App\Support\Masker::nik($anggota->nik) }}</p>
                                <p class="mt-1 text-sm text-[#64748B]">{{ $anggota->role_kk?->value === 'KepalaKeluarga' ? 'Kepala keluarga' : 'Anggota' }} • {{ $anggota->status_hunian?->value }}</p>
                            </div>
                            @if ($isKetua)
                                <div class="grid gap-2 sm:flex sm:flex-wrap">
                                    @if ($anggota->role_kk !== \App\Enums\RoleKk::KepalaKeluarga)
                                        <form method="POST" action="{{ route('ketua-rt.kk.anggota.kepala', [$kartuKeluarga->id_kk, $anggota->id_penduduk]) }}">
                                            @csrf
                                            <button type="submit" class="min-h-10 w-full rounded-lg border border-[#0B4677] px-3 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Tetapkan Kepala</button>
                                        </form>
                                    @endif
                                    @if ($anggota->role_kk !== \App\Enums\RoleKk::KepalaKeluarga)
                                    <form method="POST" action="{{ route('ketua-rt.kk.anggota.pindahkan', [$kartuKeluarga->id_kk, $anggota->id_penduduk]) }}" class="grid gap-2 sm:flex sm:flex-wrap" onsubmit="return confirm('Pindahkan anggota ini ke KK tujuan?')">
                                        @csrf
                                        <label class="sr-only" for="kk-tujuan-{{ $anggota->id_penduduk }}">KK tujuan</label>
                                        <select id="kk-tujuan-{{ $anggota->id_penduduk }}" name="id_kk_tujuan" required class="min-h-10 rounded-lg border border-[#E2E8F0] px-2 text-sm">
                                            @foreach ($daftarKk as $kkTujuan)
                                                <option value="{{ $kkTujuan->id_kk }}">{{ $kkTujuan->nomor_kk ?: 'KK '.$kkTujuan->id_kk }}</option>
                                            @endforeach
                                            <option value="baru">Buat KK baru</option>
                                        </select>
                                        <label class="sr-only" for="nomor-kk-baru-{{ $anggota->id_penduduk }}">Nomor KK baru</label>
                                        <div>
                                            <input id="nomor-kk-baru-{{ $anggota->id_penduduk }}" name="nomor_kk_baru" inputmode="numeric" maxlength="16" placeholder="Nomor KK baru (opsional)" class="min-h-10 rounded-lg border border-[#E2E8F0] px-2 text-sm">
                                            <p class="mt-1 max-w-64 text-xs text-amber-700">Jika kosong, warga pada KK baru akan melihat pengingat untuk menyampaikan nomor kepada Ketua RT.</p>
                                        </div>
                                        <button type="submit" class="min-h-10 rounded-lg border border-[#0B4677] px-3 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Pindahkan</button>
                                    </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="p-5 text-sm text-[#64748B]">Belum ada anggota KK.</div>
                @endforelse
            </div>
        </section>

        <section aria-labelledby="pengajuan-anggota" class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
            <h2 id="pengajuan-anggota" class="font-bold text-[#1E293B]">Pengajuan Penambahan Anggota</h2>
            <div class="mt-4 space-y-3">
                @forelse ($pengajuanAnggota as $pengajuan)
                    <article class="rounded-xl border border-[#E2E8F0] p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-bold text-[#1E293B]">{{ $pengajuan->dataUsulan?->nama_lengkap_usulan ?: 'Nama belum tersedia' }}</p>
                                <p class="mt-1 text-sm text-[#64748B]">{{ $pengajuan->kode_pengajuan ?: $pengajuan->nomor_registrasi }}</p>
                            </div>
                            <x-ui.status-badge :status="$pengajuan->status" />
                        </div>
                        @if ($pengajuan->catatan_revisi)
                            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">{{ $pengajuan->catatan_revisi }}</p>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-[#64748B]">Belum ada pengajuan penambahan anggota.</p>
                @endforelse
            </div>
        </section>
    </section>
@endsection

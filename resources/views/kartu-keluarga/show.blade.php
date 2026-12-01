@extends(auth()->user()?->role_user->value === 'KetuaRT' ? 'layouts.ketua-rt' : 'layouts.warga')

@section('title', 'Detail Kartu Keluarga')

@section('content')
    @php($isKetua = auth()->user()?->role_user->value === 'KetuaRT')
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
            @if ($isKetua)
                <a href="{{ route('ketua-rt.kk.anggota.create', $kartuKeluarga) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">
                    Tambah Anggota
                </a>
            @else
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
                                    <form method="POST" action="{{ route('ketua-rt.kk.anggota.pindahkan', [$kartuKeluarga->id_kk, $anggota->id_penduduk]) }}" class="flex gap-2">
                                        @csrf
                                        <label class="sr-only" for="kk-tujuan-{{ $anggota->id_penduduk }}">KK tujuan</label>
                                        <select id="kk-tujuan-{{ $anggota->id_penduduk }}" name="id_kk_tujuan" required class="min-h-10 rounded-lg border border-[#E2E8F0] px-2 text-sm">
                                            @foreach ($daftarKk as $kkTujuan)
                                                <option value="{{ $kkTujuan->id_kk }}">{{ $kkTujuan->nomor_kk ?: 'KK '.$kkTujuan->id_kk }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="min-h-10 rounded-lg border border-[#E2E8F0] px-3 text-sm font-bold text-[#1E293B] hover:bg-slate-50">Pindahkan</button>
                                    </form>
                                    @endif
                                    @if ($anggota->role_kk !== \App\Enums\RoleKk::KepalaKeluarga)
                                        <form method="POST" action="{{ route('ketua-rt.kk.anggota.keluarkan', [$kartuKeluarga->id_kk, $anggota->id_penduduk]) }}" onsubmit="return confirm('Keluarkan anggota ini dari KK? Data penduduk tidak akan dihapus.')">
                                            @csrf
                                            <button type="submit" class="min-h-10 w-full rounded-lg border border-red-300 px-3 text-sm font-bold text-red-700 hover:bg-red-50">Keluarkan</button>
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

@extends('layouts.ketua-rt')

@section('title', __('pendataan.ui.dashboard', [], 'id'))

@section('content')
    {{-- Header Halaman --}}
    <section class="mb-6 flex flex-col gap-3 border-b border-[#E2E8F0] pb-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi Ketua RT 07</p>
            <h1 class="mt-1 truncate text-2xl font-bold text-[#1E293B]">{{ __('pendataan.ui.sapaan', ['nama' => $user->nama], 'id') }}</h1>
            <p class="mt-1 text-sm text-[#64748B]">Tinjau pengajuan warga, pantau data penduduk, dan kelola kartu keluarga RT 07 RW 06.</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <a
                href="{{ route('pendataan.create') }}"
                class="inline-flex min-h-11 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
            >
                Input Pendataan
            </a>
        </div>
    </section>

    {{-- Statistik Aktual (tampil di Ringkasan & Validasi) --}}
    @if (in_array($bagian, ['ringkasan', 'validasi'], true))
        <section aria-labelledby="judul-statistik-rt" class="mb-6">
            <h2 id="judul-statistik-rt" class="sr-only">Statistik kependudukan dan pengajuan</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.stat-item
                    label="Penduduk Terdaftar"
                    :nilai="$statistik['total_penduduk']"
                    keterangan="Warga tervalidasi"
                    :aksen="true"
                />
                <x-ui.stat-item
                    label="Kartu Keluarga"
                    :nilai="$statistik['total_kk']"
                    keterangan="KK aktif terdata"
                />
                <x-ui.stat-item
                    label="Menunggu Validasi"
                    :nilai="$statistik['pending']"
                    :keterangan="'Revisi aktif: '.$statistik['revisi']"
                    :aksen="true"
                />
                <x-ui.stat-item
                    label="Pengajuan Selesai"
                    :nilai="$statistik['disetujui']"
                    :keterangan="'Ditolak: '.$statistik['ditolak']"
                />
            </div>
        </section>
    @endif

    @if (in_array($bagian, ['ringkasan', 'validasi'], true))
        {{-- Daftar Validasi Pengajuan --}}
        <section aria-labelledby="judul-validasi-rt" class="space-y-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="judul-validasi-rt" class="text-lg font-bold text-[#1E293B]">
                        {{ $bagian === 'ringkasan' ? 'Perlu Tindak Lanjut' : 'Validasi Pengajuan' }}
                    </h2>
                    <p class="text-sm text-[#64748B]">
                        {{ $bagian === 'ringkasan' ? 'Pengajuan berstatus Pending atau Revisi yang membutuhkan perhatian.' : 'Seluruh pengajuan terbaru beserta aksi persetujuan, revisi, atau penolakan.' }}
                    </p>
                </div>
                @if ($bagian === 'ringkasan')
                    <a href="{{ route('ketua-rt.dashboard', ['bagian' => 'validasi']) }}" class="text-sm font-semibold text-[#0B4677] hover:underline">
                        Lihat semua pengajuan
                    </a>
                @endif
            </div>

            @if ($bagian === 'validasi')
                <form method="GET" action="{{ route('ketua-rt.dashboard') }}" class="grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:grid-cols-[1fr_220px_auto]">
                    <input type="hidden" name="bagian" value="validasi">
                    <div>
                        <label for="cari-pengajuan" class="mb-1 block text-sm font-semibold text-[#1E293B]">Cari pengajuan</label>
                        <input
                            id="cari-pengajuan"
                            name="cari"
                            value="{{ $kataCari }}"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Kode, nama, atau NIK…"
                            class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm focus-visible:border-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]/20"
                        >
                    </div>
                    <div>
                        <label for="status-pengajuan" class="mb-1 block text-sm font-semibold text-[#1E293B]">Status</label>
                        <select id="status-pengajuan" name="status" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                            <option value="">Semua status</option>
                            @foreach (['Pending' => 'Pending', 'Revisi' => 'Revisi', 'Disetujui' => 'Disetujui', 'Ditolak' => 'Ditolak'] as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($statusFilter === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="min-h-11 self-end rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">
                        Terapkan
                    </button>
                </form>
            @endif

            @forelse ($pengajuan as $item)
                <article class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-[#1E293B]">{{ $item->kode_pengajuan ?: $item->nomor_registrasi }}</p>
                                <span class="text-xs text-[#64748B]">• {{ $item->jenis_pengajuan->value }}</span>
                            </div>
                            <p class="mt-1 break-words text-sm font-medium text-[#1E293B]">
                                {{ $item->dataUsulan?->nama_lengkap_usulan ?: 'Nama belum tersedia' }}
                            </p>
                            <p class="mt-0.5 font-mono text-xs tabular-nums text-[#64748B]">
                                NIK: {{ \App\Support\Masker::nik($item->dataUsulan?->nik) ?? '—' }}
                                @if ($item->kkTarget?->nomor_kk)
                                    • KK Tujuan: {{ $item->kkTarget->nomor_kk }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-ui.status-badge :status="$item->status" />
                            <a href="{{ route('pendataan.status', $item) }}" class="inline-flex min-h-9 items-center rounded-lg border border-[#E2E8F0] px-3 text-xs font-semibold text-[#0B4677] hover:bg-[#EAF2F8]">
                                Detail
                            </a>
                        </div>
                    </div>

                    @if ($item->alasan_penolakan)
                        <p class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800">Alasan: {{ $item->alasan_penolakan }}</p>
                    @endif
                    @if ($item->catatan_revisi)
                        <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Catatan revisi: {{ $item->catatan_revisi }}</p>
                    @endif

                    @if (in_array($item->status->value, ['Pending', 'Revisi'], true))
                        <div class="mt-5 grid gap-3 border-t border-[#E2E8F0] pt-4 sm:grid-cols-3">
                            <form method="POST" action="{{ route('pendataan.approve', $item) }}" onsubmit="return confirm('Setujui pengajuan ini dan buat data penduduk resmi?')">
                                @csrf
                                <button
                                    type="submit"
                                    data-cegah-ganda
                                    class="min-h-11 w-full rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                                >
                                    Setujui
                                </button>
                            </form>
                            <form method="POST" action="{{ route('pendataan.revisi', $item) }}" class="sm:col-span-2">
                                @csrf
                                <label for="catatan-revisi-{{ $item->id_pengajuan }}" class="sr-only">Catatan revisi</label>
                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <input
                                        id="catatan-revisi-{{ $item->id_pengajuan }}"
                                        name="catatan_revisi"
                                        required
                                        maxlength="2000"
                                        autocomplete="off"
                                        placeholder="Catatan revisi…"
                                        class="min-h-11 min-w-0 flex-1 rounded-xl border border-[#E2E8F0] px-3 text-sm text-[#1E293B] focus-visible:border-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]/20"
                                    >
                                    <button
                                        type="submit"
                                        data-cegah-ganda
                                        class="min-h-11 rounded-xl border border-amber-500 px-4 text-sm font-bold text-amber-800 transition-colors hover:bg-amber-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                                    >
                                        Minta revisi
                                    </button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('pendataan.tolak', $item) }}" class="sm:col-span-3" onsubmit="return confirm('Tolak pengajuan ini? Keputusan ini tidak dapat dibatalkan melalui workflow ini.')">
                                @csrf
                                <label for="alasan-tolak-{{ $item->id_pengajuan }}" class="sr-only">Alasan penolakan</label>
                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <input
                                        id="alasan-tolak-{{ $item->id_pengajuan }}"
                                        name="alasan_penolakan"
                                        required
                                        maxlength="2000"
                                        autocomplete="off"
                                        placeholder="Alasan penolakan…"
                                        class="min-h-11 min-w-0 flex-1 rounded-xl border border-[#E2E8F0] px-3 text-sm text-[#1E293B] focus-visible:border-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]/20"
                                    >
                                    <button
                                        type="submit"
                                        data-cegah-ganda
                                        class="min-h-11 rounded-xl border border-red-400 px-4 text-sm font-bold text-red-700 transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                                    >
                                        Tolak
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <x-ui.empty-state
                    ikon="clipboard-check"
                    judul="Belum ada pengajuan pendataan"
                    deskripsi="Pengajuan warga yang masuk akan tampil di daftar ini untuk divalidasi."
                />
            @endforelse
            @if ($pengajuan && $pengajuan->hasPages())
                <div class="pt-2">
                    {{ $pengajuan->links() }}
                </div>
            @endif
        </section>
    @elseif ($bagian === 'penduduk')
        {{-- Data Penduduk (NIK Dimasking) --}}
        <section aria-labelledby="judul-penduduk-rt" class="space-y-4">
            <div>
                <h2 id="judul-penduduk-rt" class="text-lg font-bold text-[#1E293B]">Data Penduduk</h2>
                <p class="mt-1 text-sm text-[#64748B]">Daftar penduduk tervalidasi di RT 07 RW 06. NIK disamarkan pada tampilan daftar.</p>
            </div>

            @if ($daftarPenduduk && $daftarPenduduk->isNotEmpty())
                <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                            <thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Nama Lengkap</th>
                                    <th scope="col" class="px-5 py-3">NIK</th>
                                    <th scope="col" class="px-5 py-3">Peran KK</th>
                                    <th scope="col" class="px-5 py-3">Hunian</th>
                                    <th scope="col" class="px-5 py-3">Alamat Wilayah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                @foreach ($daftarPenduduk as $warga)
                                    <tr>
                                        <td class="px-5 py-3.5 font-semibold text-[#1E293B]">{{ $warga->nama_lengkap }}</td>
                                        <td class="px-5 py-3.5 font-mono tabular-nums text-[#64748B]">{{ \App\Support\Masker::nik($warga->nik) ?? '—' }}</td>
                                        <td class="px-5 py-3.5 text-[#1E293B]">{{ $warga->role_kk?->value ?? '—' }}</td>
                                        <td class="px-5 py-3.5 text-[#64748B]">{{ $warga->status_hunian?->value ?? '—' }}</td>
                                        <td class="px-5 py-3.5 text-[#64748B]">
                                            @if ($warga->wilayah)
                                                {{ $warga->wilayah->nama_jalan }} No. {{ $warga->wilayah->nomor_rumah }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="pt-2">
                    {{ $daftarPenduduk->links() }}
                </div>
            @else
                <x-ui.empty-state
                    ikon="user"
                    judul="Belum ada data penduduk"
                    deskripsi="Data penduduk muncul setelah pengajuan warga disetujui."
                />
            @endif
        </section>
    @elseif ($bagian === 'kk')
        {{-- Manajemen Kartu Keluarga --}}
        <section aria-labelledby="judul-kk-rt" class="space-y-4">
            <div>
                <h2 id="judul-kk-rt" class="text-lg font-bold text-[#1E293B]">Kartu Keluarga</h2>
                <p class="mt-1 text-sm text-[#64748B]">Daftar Kartu Keluarga yang terdaftar di wilayah RT 07 RW 06.</p>
            </div>

            @if ($daftarKk && $daftarKk->isNotEmpty())
                <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                            <thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Nomor KK</th>
                                    <th scope="col" class="px-5 py-3">Alamat Wilayah</th>
                                    <th scope="col" class="px-5 py-3">Jumlah Anggota</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                @foreach ($daftarKk as $kk)
                                    <tr>
                                        <td class="px-5 py-3.5 font-mono font-semibold tabular-nums text-[#1E293B]">
                                            <a href="{{ route('ketua-rt.kk.show', $kk) }}" class="text-[#0B4677] hover:underline">{{ $kk->nomor_kk ?: 'Belum bernomor' }}</a>
                                        </td>
                                        <td class="px-5 py-3.5 text-[#64748B]">
                                            @if ($kk->wilayah)
                                                {{ $kk->wilayah->nama_jalan }} No. {{ $kk->wilayah->nomor_rumah }} (Blok {{ $kk->wilayah->blok }})
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 font-semibold tabular-nums text-[#0B4677]">{{ $kk->anggota_count }} orang</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="pt-2">
                    {{ $daftarKk->links() }}
                </div>
            @else
                <x-ui.empty-state
                    ikon="users"
                    judul="Belum ada data Kartu Keluarga"
                    deskripsi="Data Kartu Keluarga akan tercatat setelah pengajuan pembuatan KK disetujui."
                />
            @endif
        </section>
    @else
        {{-- Layanan Administrasi (Empty State Resmi tanpa Dummy Data) --}}
        <section aria-labelledby="judul-administrasi-rt" class="space-y-4">
            <div>
                <h2 id="judul-administrasi-rt" class="text-lg font-bold text-[#1E293B]">Pengajuan Administrasi</h2>
                <p class="mt-1 text-sm text-[#64748B]">Daftar permohonan surat pengantar atau administrasi dari warga RT 07.</p>
            </div>
            <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <p class="text-sm leading-6 text-[#64748B]">Kelola pengajuan surat pengantar dan layanan administrasi, termasuk revisi, penolakan, penyelesaian, serta dokumen keluaran.</p>
                <a href="{{ route('ketua-rt.layanan.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">
                    Buka Pengajuan Layanan
                </a>
            </div>
        </section>
    @endif
@endsection

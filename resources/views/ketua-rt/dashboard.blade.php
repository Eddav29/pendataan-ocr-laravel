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
        <section aria-labelledby="judul-penduduk-rt" class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="judul-penduduk-rt" class="text-lg font-bold text-[#1E293B]">Data Penduduk</h2>
                    <p class="mt-1 text-sm text-[#64748B]">Pencarian dan filter diproses di server. NIK dan nomor KK selalu disamarkan.</p>
                </div>
                <a href="{{ route('ketua-rt.penduduk.export', array_merge($pendudukFilter, ['bagian' => 'penduduk'])) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#0B4677] px-4 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Export semua hasil</a>
            </div>

            <form method="GET" action="{{ route('ketua-rt.dashboard') }}" class="grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
                <input type="hidden" name="bagian" value="penduduk">
                <div class="sm:col-span-2 lg:col-span-4">
                    <label for="cari-penduduk" class="mb-1 block text-sm font-semibold">Cari nama, NIK, atau nomor KK</label>
                    <input id="cari-penduduk" name="cari" value="{{ $pendudukFilter['cari'] ?? '' }}" maxlength="100" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm focus-visible:border-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]/20">
                </div>
                <div>
                    <label for="filter-hunian" class="mb-1 block text-sm font-semibold">Status hunian</label>
                    <select id="filter-hunian" name="status_hunian" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                        <option value="">Semua</option>
                        @foreach ($pendudukOptions['status_hunian'] as $option)
                            <option value="{{ $option }}" @selected(($pendudukFilter['status_hunian'] ?? '') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-kelamin" class="mb-1 block text-sm font-semibold">Jenis kelamin</label>
                    <select id="filter-kelamin" name="jenis_kelamin" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                        <option value="">Semua</option>
                        @foreach ($pendudukOptions['jenis_kelamin'] as $option)
                            <option value="{{ $option }}" @selected(($pendudukFilter['jenis_kelamin'] ?? '') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-kk" class="mb-1 block text-sm font-semibold">Status dalam KK</label>
                    <select id="filter-kk" name="status_kk" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                        <option value="">Semua</option>
                        @foreach ($pendudukOptions['status_kk'] as $option)
                            <option value="{{ $option }}" @selected(($pendudukFilter['status_kk'] ?? '') === $option)>{{ $option === 'KepalaKeluarga' ? 'Kepala Keluarga' : 'Anggota' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort-penduduk" class="mb-1 block text-sm font-semibold">Urutkan</label>
                    <select id="sort-penduduk" name="sort" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                        <option value="tanggal_pendataan" @selected(($pendudukFilter['sort'] ?? 'tanggal_pendataan') === 'tanggal_pendataan')>Tanggal pendataan</option>
                        <option value="nama_lengkap" @selected(($pendudukFilter['sort'] ?? '') === 'nama_lengkap')>Nama lengkap</option>
                    </select>
                </div>
                <div>
                    <label for="direction-penduduk" class="mb-1 block text-sm font-semibold">Arah</label>
                    <select id="direction-penduduk" name="direction" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                        <option value="desc" @selected(($pendudukFilter['direction'] ?? 'desc') === 'desc')>Terbaru / Z-A</option>
                        <option value="asc" @selected(($pendudukFilter['direction'] ?? '') === 'asc')>Terlama / A-Z</option>
                    </select>
                </div>
                <div>
                    <label for="tanggal-mulai" class="mb-1 block text-sm font-semibold">Tanggal mulai</label>
                    <input id="tanggal-mulai" type="date" name="tanggal_mulai" value="{{ $pendudukFilter['tanggal_mulai'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm">
                </div>
                <div>
                    <label for="tanggal-akhir" class="mb-1 block text-sm font-semibold">Tanggal akhir</label>
                    <input id="tanggal-akhir" type="date" name="tanggal_akhir" value="{{ $pendudukFilter['tanggal_akhir'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm">
                </div>
                <div>
                    <label for="per-page-penduduk" class="mb-1 block text-sm font-semibold">Per halaman</label>
                    <select id="per-page-penduduk" name="per_page" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                        @foreach ([10, 25, 50, 100] as $jumlah)
                            <option value="{{ $jumlah }}" @selected((int) ($pendudukFilter['per_page'] ?? 10) === $jumlah)>{{ $jumlah }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2 lg:col-span-1">
                    <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">Terapkan</button>
                    <a href="{{ route('ketua-rt.dashboard', ['bagian' => 'penduduk']) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold">Reset</a>
                </div>
            </form>

            @if ($daftarPenduduk && $daftarPenduduk->isNotEmpty())
                <form method="GET" action="{{ route('ketua-rt.penduduk.export') }}" class="space-y-3">
                    @foreach ($pendudukFilter as $key => $value)
                        @if (is_scalar($value) && $value !== '')
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm text-[#64748B]">{{ $daftarPenduduk->total() }} penduduk ditemukan.</p>
                        <button type="submit" class="min-h-10 rounded-xl border border-[#0B4677] px-4 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Export terpilih</button>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
                        <div class="overflow-x-auto">
                            <table class="min-w-[980px] divide-y divide-[#E2E8F0] text-left text-sm">
                                <thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                                    <tr>
                                        <th class="w-10 px-4 py-3"><span class="sr-only">Pilih</span></th>
                                        <th class="px-4 py-3">No</th>
                                        <th class="px-4 py-3">Nama lengkap</th>
                                        <th class="px-4 py-3">NIK</th>
                                        <th class="px-4 py-3">Nomor KK</th>
                                        <th class="px-4 py-3">Jenis kelamin</th>
                                        <th class="px-4 py-3">Hunian</th>
                                        <th class="px-4 py-3">Status KK</th>
                                        <th class="px-4 py-3">Tanggal pendataan</th>
                                        <th class="px-4 py-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2E8F0]">
                                    @foreach ($daftarPenduduk as $warga)
                                        @php($nomorKk = $warga->kartuKeluarga?->nomor_kk)
                                        <tr>
                                            <td class="px-4 py-3"><input type="checkbox" name="ids[]" value="{{ $warga->id_penduduk }}" aria-label="Pilih {{ $warga->nama_lengkap }}" class="size-4 rounded border-slate-300 accent-[#0B4677]"></td>
                                            <td class="px-4 py-3 text-[#64748B]">{{ $daftarPenduduk->firstItem() + $loop->index }}</td>
                                            <td class="px-4 py-3 font-semibold text-[#1E293B]">{{ $warga->nama_lengkap }}</td>
                                            <td class="px-4 py-3 font-mono tabular-nums text-[#64748B]">{{ \App\Support\Masker::nik($warga->nik) ?? '—' }}</td>
                                            <td class="px-4 py-3 font-mono tabular-nums text-[#64748B]">{{ $nomorKk ? substr($nomorKk, 0, 4).str_repeat('*', max(0, strlen($nomorKk) - 4)) : '—' }}</td>
                                            <td class="px-4 py-3">{{ $warga->jenis_kelamin?->value ?? '—' }}</td>
                                            <td class="px-4 py-3">{{ $warga->status_hunian?->value ?? '—' }}</td>
                                            <td class="px-4 py-3">{{ $warga->role_kk?->value === 'KepalaKeluarga' ? 'Kepala Keluarga' : ($warga->role_kk?->value ?? '—') }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">{{ $warga->created_at?->format('d-m-Y') ?? '—' }}</td>
                                            <td class="px-4 py-3">
                                                @if ($warga->id_kk)
                                                    <a href="{{ route('ketua-rt.kk.show', $warga->id_kk) }}" class="font-semibold text-[#0B4677] hover:underline">Detail</a>
                                                @else
                                                    <span class="text-[#64748B]">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="pt-2">{{ $daftarPenduduk->links() }}</div>
                </form>
            @else
                <x-ui.empty-state ikon="user" judul="Belum ada data penduduk" deskripsi="Data penduduk muncul setelah pengajuan warga disetujui." />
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

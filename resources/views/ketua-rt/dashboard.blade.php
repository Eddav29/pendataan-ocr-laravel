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
            @if (auth()->user()?->role_user !== \App\Enums\RoleUser::Sekretaris)
                <a
                    href="{{ route('pendataan.create') }}"
                    class="inline-flex min-h-11 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
                >
                    Input Pendataan
                </a>
            @endif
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
        <section aria-labelledby="judul-validasi-rt" data-datatable-shell class="space-y-4">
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

            @if ($bagian === 'ringkasan')
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center" data-datatable-toolbar><label class="min-w-0 flex-1"><span class="sr-only">Cari pengajuan</span><input type="search" data-datatable-search placeholder="Cari kode, nama, atau NIK…" class="min-h-10 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm focus:border-[#0B4677] focus:outline-none focus:ring-2 focus:ring-[#0B4677]/20"></label></div>
            @endif

            @if ($bagian === 'validasi')
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center" data-datatable-toolbar><label class="min-w-0 flex-1"><span class="sr-only">Cari pengajuan</span><input type="search" data-datatable-search value="{{ $kataCari }}" placeholder="Cari kode, nama, atau NIK…" class="min-h-10 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm focus:border-[#0B4677] focus:outline-none focus:ring-2 focus:ring-[#0B4677]/20"></label><button type="button" data-filter-toggle aria-expanded="false" aria-controls="filter-pengajuan" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-bold text-[#0B4677]">☷ Filter</button></div>
                <form id="filter-pengajuan" method="GET" action="{{ route('ketua-rt.dashboard') }}" data-datatable-filters data-datatable-advanced hidden class="grid gap-3 rounded-xl border border-[#E2E8F0] bg-slate-50 p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <input type="hidden" name="bagian" value="validasi">
                    <div><label for="status-pengajuan" class="mb-1 block text-sm font-semibold">Status</label><select id="status-pengajuan" name="status" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Semua status</option>@foreach (['Pending', 'Revisi', 'Disetujui', 'Ditolak'] as $nilai)<option value="{{ $nilai }}" @selected($statusFilter === $nilai)>{{ $nilai }}</option>@endforeach</select></div>
                    <div><label class="mb-1 block text-sm font-semibold">Jenis pengajuan</label><select name="jenis_pengajuan" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Semua jenis</option>@foreach (\App\Enums\JenisPengajuan::cases() as $jenis)<option value="{{ $jenis->value }}">{{ $jenis->value }}</option>@endforeach</select></div><div><label class="mb-1 block text-sm font-semibold">Tanggal mulai</label><input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></div><div><label class="mb-1 block text-sm font-semibold">Tanggal akhir</label><input type="date" name="tanggal_akhir" value="{{ request('tanggal_akhir') }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></div>
                    <div class="flex gap-2"><button type="submit" class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Terapkan</button><button type="button" data-datatable-reset class="min-h-11 rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold">Reset</button></div>
                </form><div data-datatable-chips hidden class="flex flex-wrap items-center gap-2 text-xs" aria-label="Filter aktif"></div>
            @endif

            <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
                <div class="overflow-x-auto">
                    <table data-datatable="pengajuan" data-url="{{ route('ketua-rt.pengajuan.data', ['bagian' => $bagian]) }}" data-placeholder="Cari kode, nama, atau NIK…" data-default-order="6" data-default-direction="desc" class="min-w-[960px] divide-y divide-[#E2E8F0] text-left text-sm">
                        <thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]"><tr>
                            <th class="px-4 py-3">No</th><th class="px-4 py-3" data-sort="tanggal_pengajuan">Kode</th><th class="px-4 py-3" data-sort="jenis_pengajuan">Jenis</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">NIK</th><th class="px-4 py-3" data-sort="status">Status</th><th class="px-4 py-3" data-sort="tanggal_pengajuan">Tanggal</th><th class="px-4 py-3">Aksi</th>
                        </tr></thead>
                        <tbody class="divide-y divide-[#E2E8F0]"></tbody>
                    </table>
                </div>
            </div>
        </section>
    @elseif ($bagian === 'penduduk')
        <section aria-labelledby="judul-penduduk-rt" data-datatable-shell class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-col gap-3 border-b border-[#E2E8F0] px-5 py-5 sm:flex-row sm:items-end sm:justify-between sm:px-6">
                <div>
                    <h2 id="judul-penduduk-rt" class="text-lg font-bold text-[#1E293B]">Data Penduduk</h2>
                    <p class="mt-1 text-sm text-[#64748B]">Pencarian dan filter diproses di server. NIK dan nomor KK selalu disamarkan.</p>
                </div>
                @if (auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT)
                    <div class="flex flex-wrap gap-2"><a href="{{ route('ketua-rt.penduduk.arsip') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677] hover:bg-[#EAF2F8]">Lihat arsip</a><a href="{{ route('ketua-rt.penduduk.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">Tambah Penduduk</a></div>
                @endif
            </div>
            <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:px-6" data-datatable-toolbar>
                <label class="relative min-w-0 flex-1"><span class="sr-only">Cari penduduk</span><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[#64748B]">⌕</span><input type="search" data-datatable-search value="{{ $pendudukFilter['cari'] ?? '' }}" placeholder="Cari nama, NIK, atau nomor KK…" class="min-h-10 w-full rounded-xl border border-[#E2E8F0] py-2 pl-9 pr-3 text-sm focus:border-[#0B4677] focus:outline-none focus:ring-2 focus:ring-[#0B4677]/20"></label>
                <div class="flex flex-wrap items-center gap-2"><select data-datatable-length aria-label="Jumlah data per halaman" class="min-h-10 rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option></select><button type="button" data-filter-toggle aria-expanded="false" aria-controls="filter-penduduk" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-bold text-[#0B4677]">☷ <span class="ml-1">Filter</span></button><a href="{{ route('ketua-rt.penduduk.export', array_merge($pendudukFilter, ['bagian' => 'penduduk'])) }}" data-penduduk-export-all data-base-url="{{ route('ketua-rt.penduduk.export') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#0B4677] px-4 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">⇩ <span class="ml-1">Export semua</span></a></div>
            </div>

            <form id="filter-penduduk" method="GET" action="{{ route('ketua-rt.dashboard') }}" data-datatable-filters data-datatable-advanced hidden class="mx-5 mt-4 grid gap-3 rounded-xl border border-[#E2E8F0] bg-slate-50 p-4 sm:mx-6 sm:grid-cols-2 lg:grid-cols-4">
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
                    <a href="{{ route('ketua-rt.dashboard', ['bagian' => 'penduduk']) }}" data-datatable-reset class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold">Reset</a>
                </div>
            </form>

            <div data-penduduk-chips class="flex flex-wrap items-center gap-2 text-xs" aria-label="Filter aktif" @if (! collect($pendudukFilter)->where(fn ($value) => is_scalar($value) && $value !== '' && $value !== 'penduduk')->isNotEmpty()) hidden @endif>
                <span class="font-semibold text-[#64748B]">Filter aktif:</span>
                @foreach ($pendudukFilter as $key => $value)
                    @if (is_scalar($value) && $value !== '' && ! in_array($key, ['bagian', 'cari', 'sort', 'direction', 'per_page'], true))
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#EAF2F8] px-3 py-1.5 font-semibold text-[#0B4677]">{{ $value }} <button type="button" data-filter-remove="{{ $key }}" aria-label="Hapus filter {{ $key }}">×</button></span>
                    @endif
                @endforeach
                <button type="button" data-datatable-reset class="font-bold text-red-700 hover:underline">Hapus semua</button>
            </div>

            <form id="export-penduduk-selected" method="GET" action="{{ route('ketua-rt.penduduk.export') }}" data-penduduk-export-form class="space-y-3">
                    @foreach ($pendudukFilter as $key => $value)
                        @if (is_scalar($value) && $value !== '')
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm text-[#64748B]">{{ $daftarPenduduk->total() }} penduduk ditemukan.</p>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
                        <div class="overflow-x-auto">
                            <table data-datatable="penduduk" data-url="{{ route('ketua-rt.penduduk.data') }}" data-placeholder="Cari nama, NIK, atau nomor KK…" data-default-order="0" data-default-direction="desc" data-default-sort="tanggal_pendataan" class="w-full divide-y divide-[#E2E8F0] text-left text-sm">
                                <thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                                    <tr>
                                        <th class="px-4 py-3">No</th>
                                        <th class="px-4 py-3" data-sort="nama_lengkap">Nama penduduk</th>
                                        <th class="px-4 py-3">NIK</th>
                                        <th class="px-4 py-3">KK</th>
                                        <th class="px-4 py-3">Status hunian</th>
                                        <th class="px-4 py-3">Status dalam KK</th>
                                        <th class="px-4 py-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2E8F0]">
                                    @forelse ($daftarPenduduk as $warga)
                                        @php($nomorKk = $warga->kartuKeluarga?->nomor_kk)
                                        <tr>
                                            <td class="px-4 py-3">{{ $daftarPenduduk->firstItem() + $loop->index }}</td>
                                            <td class="px-4 py-3"><div class="font-semibold text-[#1E293B]">{{ $warga->nama_lengkap }}</div><div class="text-xs text-[#64748B]">{{ $warga->jenis_kelamin?->value ?? '—' }}@if ($warga->tanggal_lahir) · {{ $warga->tanggal_lahir->age }} tahun @endif</div></td>
                                            <td class="px-4 py-3 font-mono tabular-nums text-[#64748B]">{{ \App\Support\Masker::nik($warga->nik) ?? '—' }}</td>
                                            <td class="px-4 py-3 font-mono tabular-nums text-[#64748B]">{{ $nomorKk ? substr($nomorKk, 0, 4).str_repeat('*', max(0, strlen($nomorKk) - 4)) : '—' }}</td>
                                            <td class="px-4 py-3"><span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ $warga->status_hunian?->value ?? '—' }}</span></td>
                                            <td class="px-4 py-3">{{ $warga->role_kk?->value === 'KepalaKeluarga' ? 'Kepala keluarga' : ($warga->role_kk?->value ?? '—') }}</td>
                                            <td class="px-4 py-3"><div class="flex items-center justify-center gap-1"><a href="{{ route('ketua-rt.penduduk.show', $warga) }}" class="font-semibold text-[#0B4677] hover:underline">Detail</a>@if (auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT)<a href="{{ route('ketua-rt.penduduk.edit', $warga) }}" class="font-semibold text-[#0B4677] hover:underline">Edit</a>@endif</div></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-[#64748B]">Belum ada data penduduk.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="pt-2">{{ $daftarPenduduk->links() }}</div>
                </form>
                <noscript>
                    <div class="sr-only">
                        @foreach ($daftarPenduduk as $warga)
                            {{ $warga->nama_lengkap }}
                            {{ \App\Support\Masker::nik($warga->nik) }}
                            @if ($warga->kartuKeluarga?->nomor_kk)
                                {{ substr($warga->kartuKeluarga->nomor_kk, 0, 4).str_repeat('*', max(0, strlen($warga->kartuKeluarga->nomor_kk) - 4)) }}
                            @endif
                        @endforeach
                    </div>
                </noscript>
            <dialog data-archive-dialog class="w-[min(28rem,calc(100%-2rem))] rounded-2xl border border-[#E2E8F0] p-0 shadow-2xl backdrop:bg-slate-900/40">
                <div class="p-5">
                    <h3 class="text-lg font-bold text-[#1E293B]">Arsipkan data penduduk?</h3>
                    <p class="mt-2 text-sm leading-6 text-[#64748B]">Data tidak dihapus permanen. Data akan dipindahkan dari daftar aktif dan tetap dapat dilihat pada halaman arsip.</p>
                    <div class="mt-5 flex justify-end gap-2"><button type="button" data-archive-cancel class="min-h-10 rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold">Batal</button><button type="button" data-archive-confirm class="min-h-10 rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white">Arsipkan</button></div>
                </div>
            </dialog>
        </section>
    @elseif ($bagian === 'kk')
        <section aria-labelledby="judul-kk-rt" data-datatable-shell class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-[#E2E8F0] px-5 py-5 sm:flex-row sm:items-end sm:justify-between sm:px-6">
                <div><h2 id="judul-kk-rt" class="text-lg font-bold text-[#1E293B]">Kartu Keluarga</h2><p class="mt-1 text-sm text-[#64748B]">Kelola dan telusuri Kartu Keluarga berdasarkan wilayah dan anggota.</p></div>
                <div class="flex flex-wrap gap-2">@if (auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT)<a href="{{ route('ketua-rt.kk.create') }}" class="inline-flex min-h-10 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white">Buat KK</a>@endif<a href="{{ route('ketua-rt.kk.arsip') }}" class="inline-flex min-h-10 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677]">Lihat arsip</a></div>
            </div>
            <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <label class="relative min-w-0 flex-1"><span class="sr-only">Cari Kartu Keluarga</span><input type="search" data-datatable-search value="{{ request('cari') }}" placeholder="Cari nomor KK, kepala keluarga, atau anggota…" class="min-h-10 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm focus:border-[#0B4677] focus:outline-none focus:ring-2 focus:ring-[#0B4677]/20"></label>
                <div class="flex flex-wrap gap-2"><button type="button" data-filter-toggle aria-expanded="false" aria-controls="filter-kk" class="inline-flex min-h-10 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-bold text-[#0B4677]">☷ Filter</button><select data-datatable-length aria-label="Jumlah data per halaman" class="min-h-10 rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option>10</option><option>25</option><option>50</option><option>100</option></select></div>
            </div>
            <form id="filter-kk" method="GET" action="{{ route('ketua-rt.dashboard') }}" data-datatable-filters data-datatable-advanced hidden class="mx-5 grid gap-3 rounded-xl border border-[#E2E8F0] bg-slate-50 p-4 sm:mx-6 sm:grid-cols-2 lg:grid-cols-4">
                <input type="hidden" name="bagian" value="kk">
                <div class="sm:col-span-2"><label class="mb-1 block text-sm font-semibold">Wilayah</label><select name="wilayah" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Semua wilayah</option>@foreach ($wilayahPilihan as $wilayah)<option value="{{ $wilayah->id_wilayah }}">{{ $wilayah->nama_jalan }} No. {{ $wilayah->nomor_rumah }} (Blok {{ $wilayah->blok }})</option>@endforeach</select></div>
                <div><label class="mb-1 block text-sm font-semibold">Anggota minimal</label><input type="number" min="0" name="anggota_min" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></div><div><label class="mb-1 block text-sm font-semibold">Anggota maksimal</label><input type="number" min="0" name="anggota_max" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></div>
                <div class="flex gap-2"><button type="submit" class="min-h-11 flex-1 rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white">Terapkan</button><button type="button" data-datatable-reset class="min-h-11 rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold">Reset</button></div>
            </form>
            <div data-datatable-chips hidden class="flex flex-wrap items-center gap-2 px-5 py-3 text-xs sm:px-6" aria-label="Filter aktif"></div>
            <div class="overflow-hidden border-t border-[#E2E8F0]"><div class="overflow-x-auto"><table data-datatable="kk" data-url="{{ route('ketua-rt.kk.data') }}" data-placeholder="Cari nomor KK, kepala keluarga, atau anggota…" data-default-order="5" data-default-direction="desc" class="min-w-[900px] divide-y divide-[#E2E8F0] text-left text-sm"><thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]"><tr><th class="px-4 py-3">No</th><th class="px-4 py-3" data-sort="nomor_kk">Nomor KK</th><th class="px-4 py-3">Kepala Keluarga</th><th class="px-4 py-3">Alamat Wilayah</th><th class="px-4 py-3" data-sort="jumlah_anggota">Jumlah Anggota</th><th class="px-4 py-3" data-sort="tanggal_pendataan">Tanggal Pendataan</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]"></tbody></table></div></div>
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

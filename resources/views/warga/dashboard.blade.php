@extends('layouts.warga')

@section('title', __('pendataan.ui.dashboard', [], 'id'))

@section('content')
    {{-- Header Halaman --}}
    <section class="mb-6 flex flex-col gap-3 border-b border-[#E2E8F0] pb-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Portal Warga RT 07</p>
            <h1 class="mt-1 truncate text-2xl font-bold text-[#1E293B]">{{ __('pendataan.ui.sapaan', ['nama' => $user->nama], 'id') }}</h1>
            <p class="mt-1 text-sm text-[#64748B]">Kelola informasi kependudukan, kartu keluarga, dan pantau status pengajuan Anda.</p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <x-ui.status-badge :status="$user->status_aktif" />
            <a
                href="{{ route('akun.profil') }}"
                class="inline-flex min-h-11 items-center rounded-xl border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#0B4677] transition-colors hover:bg-[#EAF2F8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]"
            >
                Pengaturan Akun
            </a>
        </div>
    </section>

    @if ($bagian === 'ringkasan')
        {{-- Ringkasan Status Pendataan --}}
        <section aria-labelledby="judul-ringkasan-warga" class="space-y-6">
            <h2 id="judul-ringkasan-warga" class="sr-only">Ringkasan status pendataan</h2>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-ui.stat-item
                    label="Status Penduduk"
                    :nilai="$penduduk ? 'Terdata' : 'Belum Terdata'"
                    :keterangan="$penduduk?->status_hunian?->value ?? 'Belum terhubung ke data penduduk'"
                    :aksen="true"
                />
                <x-ui.stat-item
                    label="Anggota Kartu Keluarga"
                    :nilai="$anggotaKk->count()"
                    :keterangan="$kartuKeluarga ? 'No. KK: '.($kartuKeluarga->nomor_kk ?: 'Belum bernomor') : 'Belum terhubung ke KK'"
                />
                <x-ui.stat-item
                    label="Total Pengajuan"
                    :nilai="$riwayatPengajuan->count()"
                    :keterangan="$pengajuanTerbaru ? 'Terakhir: '.$pengajuanTerbaru->status->value : 'Belum ada riwayat pengajuan'"
                />
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                    <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] pb-3">
                        <h3 class="text-base font-bold text-[#1E293B]">Profil Ringkas</h3>
                        <a href="{{ route('warga.dashboard', ['bagian' => 'profil']) }}" class="text-sm font-semibold text-[#0B4677] hover:underline">Lihat detail</a>
                    </div>
                    @if ($penduduk)
                        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-[#64748B]">Nama Lengkap</dt>
                                <dd class="mt-0.5 font-semibold text-[#1E293B]">{{ $penduduk->nama_lengkap }}</dd>
                            </div>
                            <div>
                                <dt class="text-[#64748B]">NIK (Disamarkan)</dt>
                                <dd class="mt-0.5 font-mono font-semibold tabular-nums text-[#1E293B]">{{ $nikTersamar ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[#64748B]">Peran di KK</dt>
                                <dd class="mt-0.5 font-semibold text-[#1E293B]">{{ $penduduk->role_kk?->value ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[#64748B]">Wilayah Domisili</dt>
                                <dd class="mt-0.5 font-semibold text-[#1E293B]">
                                    @if ($penduduk->wilayah)
                                        {{ $penduduk->wilayah->nama_jalan }} No. {{ $penduduk->wilayah->nomor_rumah }}
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    @else
                        <div class="mt-4">
                            <x-ui.empty-state
                                ikon="user"
                                judul="Data penduduk belum terhubung"
                                deskripsi="Akun Anda belum memiliki catatan penduduk aktif."
                            />
                        </div>
                    @endif
                </section>

                <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                    <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] pb-3">
                        <h3 class="text-base font-bold text-[#1E293B]">Pengajuan Terbaru</h3>
                        <a href="{{ route('warga.dashboard', ['bagian' => 'riwayat']) }}" class="text-sm font-semibold text-[#0B4677] hover:underline">Semua riwayat</a>
                    </div>
                    @if ($pengajuanTerbaru)
                        <div class="mt-4 space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="font-bold text-[#1E293B]">{{ $pengajuanTerbaru->kode_pengajuan ?: $pengajuanTerbaru->nomor_registrasi }}</span>
                                <x-ui.status-badge :status="$pengajuanTerbaru->status" />
                            </div>
                            <p class="text-[#64748B]">
                                Jenis: <span class="font-semibold text-[#1E293B]">{{ $pengajuanTerbaru->jenis_pengajuan->value }}</span>
                            </p>
                            @if ($pengajuanTerbaru->tanggal_pengajuan)
                                <p class="text-[#64748B]">
                                    Tanggal: <span class="tabular-nums text-[#1E293B]">{{ $pengajuanTerbaru->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</span>
                                </p>
                            @endif
                            @if ($pengajuanTerbaru->catatan_revisi)
                                <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-900">
                                    Catatan revisi: {{ $pengajuanTerbaru->catatan_revisi }}
                                </p>
                            @endif
                        </div>
                    @else
                        <div class="mt-4">
                            <x-ui.empty-state
                                ikon="clock"
                                judul="Belum ada pengajuan"
                                deskripsi="Riwayat pengajuan pendataan milik Anda akan tampil di sini."
                            />
                        </div>
                    @endif
                </section>
            </div>
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] pb-3">
                    <h3 class="text-base font-bold text-[#1E293B]">Notifikasi Terbaru</h3>
                    <a href="{{ route('notifikasi.index') }}" class="text-sm font-semibold text-[#0B4677] hover:underline">Lihat semua</a>
                </div>
                @if ($notifikasiTerbaru->isNotEmpty())
                    <div class="mt-3 divide-y divide-[#E2E8F0]">
                        @foreach ($notifikasiTerbaru as $item)
                            <div class="flex items-start gap-3 py-3 text-sm">
                                @if (! $item->read_at)<span class="mt-2 size-2 shrink-0 rounded-full bg-[#0B4677]"></span>@endif
                                <div class="min-w-0">
                                    <p class="font-semibold text-[#1E293B]">{{ $item->data['judul'] ?? 'Notifikasi' }}</p>
                                    <p class="mt-1 text-[#64748B]">{{ $item->data['pesan'] ?? '-' }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-4 text-sm text-[#64748B]">Belum ada notifikasi.</p>
                @endif
            </section>
        </section>
    @elseif ($bagian === 'profil')
        {{-- Profil Saya --}}
        <section aria-labelledby="judul-profil-saya" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 sm:p-6">
            <h2 id="judul-profil-saya" class="text-lg font-bold text-[#1E293B]">Profil Saya</h2>
            <p class="mt-1 text-sm text-[#64748B]">Data identitas resmi yang tercatat pada sistem RT 07.</p>

            @if ($penduduk)
                <dl class="mt-6 grid gap-4 border-t border-[#E2E8F0] pt-5 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <dt class="text-[#64748B]">Nama Lengkap</dt>
                        <dd class="mt-1 font-semibold text-[#1E293B]">{{ $penduduk->nama_lengkap }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">NIK (Disamarkan)</dt>
                        <dd class="mt-1 font-mono font-semibold tabular-nums text-[#1E293B]">{{ $nikTersamar ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Jenis Kelamin</dt>
                        <dd class="mt-1 font-semibold text-[#1E293B]">{{ $penduduk->jenis_kelamin?->value ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Tempat, Tanggal Lahir</dt>
                        <dd class="mt-1 font-semibold text-[#1E293B]">
                            {{ $penduduk->tempat_lahir }}, {{ $penduduk->tanggal_lahir?->translatedFormat('d M Y') ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Status Perkawinan</dt>
                        <dd class="mt-1 font-semibold text-[#1E293B]">{{ $penduduk->status_perkawinan?->value ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Status Hunian</dt>
                        <dd class="mt-1 font-semibold text-[#1E293B]">{{ $penduduk->status_hunian?->value ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Peran Kartu Keluarga</dt>
                        <dd class="mt-1 font-semibold text-[#1E293B]">{{ $penduduk->role_kk?->value ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Email Akun</dt>
                        <dd class="mt-1 break-all font-semibold text-[#1E293B]">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#64748B]">Alamat Domisili</dt>
                        <dd class="mt-1 font-semibold text-[#1E293B]">
                            @if ($penduduk->wilayah)
                                {{ $penduduk->wilayah->nama_jalan }} No. {{ $penduduk->wilayah->nomor_rumah }} (Blok {{ $penduduk->wilayah->blok }})
                            @else
                                {{ $penduduk->alamat_lengkap ?: '—' }}
                            @endif
                        </dd>
                    </div>
                </dl>
            @else
                <div class="mt-5">
                    <x-ui.empty-state
                        ikon="user"
                        judul="Profil penduduk belum tersedia"
                        deskripsi="Data profil penduduk hanya muncul setelah pengajuan Anda disetujui Ketua RT."
                    />
                </div>
            @endif
        </section>
    @elseif ($bagian === 'kk')
        {{-- Kartu Keluarga --}}
        <section aria-labelledby="judul-kk-warga" class="space-y-4">
            <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="judul-kk-warga" class="text-lg font-bold text-[#1E293B]">Kartu Keluarga</h2>
                    @if ($kartuKeluarga && $penduduk?->role_kk?->value === 'KepalaKeluarga')
                        <a href="{{ route('warga.kk.show', $kartuKeluarga) }}" class="text-sm font-bold text-[#0B4677] hover:underline">Kelola KK</a>
                    @endif
                </div>
                @if ($kartuKeluarga)
                    @if ($kartuKeluarga->nomor_kk === null)
                        <div role="status" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Nomor KK Anda belum tercatat. Silakan sampaikan nomor KK kepada Ketua RT agar data dapat dilengkapi.</div>
                    @endif
                    <dl class="mt-4 grid gap-4 border-t border-[#E2E8F0] pt-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-[#64748B]">Nomor KK</dt>
                            <dd class="mt-1 font-mono font-semibold tabular-nums text-[#1E293B]">{{ $kartuKeluarga->nomor_kk ?: 'Belum ditetapkan' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Alamat Wilayah</dt>
                            <dd class="mt-1 font-semibold text-[#1E293B]">
                                @if ($kartuKeluarga->wilayah)
                                    {{ $kartuKeluarga->wilayah->nama_jalan }} No. {{ $kartuKeluarga->wilayah->nomor_rumah }}, RT {{ $kartuKeluarga->wilayah->rt }} / RW {{ $kartuKeluarga->wilayah->rw }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </dl>
                @else
                    <div class="mt-4">
                        <x-ui.empty-state
                            ikon="users"
                            judul="Belum terhubung ke Kartu Keluarga"
                            deskripsi="Data Kartu Keluarga Anda belum tersedia pada sistem."
                        />
                    </div>
                @endif
            </div>

            @if ($anggotaKk->isNotEmpty())
                <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
                    <div class="border-b border-[#E2E8F0] px-5 py-4">
                        <h3 class="text-base font-bold text-[#1E293B]">Daftar Anggota Keluarga ({{ $anggotaKk->count() }})</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                            <thead class="bg-[#EAF2F8]/60 text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Nama</th>
                                    <th scope="col" class="px-5 py-3">NIK</th>
                                    <th scope="col" class="px-5 py-3">Peran KK</th>
                                    <th scope="col" class="px-5 py-3">Hunian</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                @foreach ($anggotaKk as $anggota)
                                    <tr>
                                        <td class="px-5 py-3.5 font-semibold text-[#1E293B]">{{ $anggota->nama_lengkap }}</td>
                                        <td class="px-5 py-3.5 font-mono tabular-nums text-[#64748B]">{{ \App\Support\Masker::nik($anggota->nik) ?? '—' }}</td>
                                        <td class="px-5 py-3.5 text-[#1E293B]">{{ $anggota->role_kk?->value ?? '—' }}</td>
                                        <td class="px-5 py-3.5 text-[#64748B]">{{ $anggota->status_hunian?->value ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>
    @elseif ($bagian === 'riwayat')
        {{-- Riwayat Pengajuan --}}
        <section aria-labelledby="judul-riwayat-warga" class="space-y-4">
            <div>
                <h2 id="judul-riwayat-warga" class="text-lg font-bold text-[#1E293B]">Riwayat Pengajuan</h2>
                <p class="mt-1 text-sm text-[#64748B]">Daftar pengajuan pendataan yang pernah Anda kirimkan.</p>
            </div>

            @if ($riwayatPengajuan->isEmpty())
                <x-ui.empty-state
                    ikon="clock"
                    judul="Belum ada riwayat pengajuan"
                    deskripsi="Pengajuan yang Anda kirim melalui sistem akan tercatat di halaman ini."
                />
            @else
                <div class="space-y-3">
                    @foreach ($riwayatPengajuan as $item)
                        <article class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#1E293B]">{{ $item->kode_pengajuan ?: $item->nomor_registrasi }}</p>
                                    <p class="mt-0.5 text-sm text-[#64748B]">
                                        {{ $item->jenis_pengajuan->value }}
                                        @if ($item->tanggal_pengajuan)
                                            • <span class="tabular-nums">{{ $item->tanggal_pengajuan->translatedFormat('d M Y, H:i') }}</span>
                                        @endif
                                    </p>
                                </div>
                                <x-ui.status-badge :status="$item->status" />
                            </div>
                            @if ($item->catatan_revisi)
                                <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                                    Catatan revisi: {{ $item->catatan_revisi }}
                                </p>
                            @endif
                            @if ($item->alasan_penolakan)
                                <p class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                                    Alasan penolakan: {{ $item->alasan_penolakan }}
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @else
        {{-- Layanan Administrasi (Empty State Resmi tanpa Dummy Data) --}}
        <section aria-labelledby="judul-layanan-administrasi" class="space-y-4">
            <div>
                <h2 id="judul-layanan-administrasi" class="text-lg font-bold text-[#1E293B]">Layanan Administrasi</h2>
                <p class="mt-1 text-sm text-[#64748B]">Pengajuan surat pengantar dan layanan administrasi warga RT 07.</p>
            </div>
            <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <p class="text-sm leading-6 text-[#64748B]">Ajukan layanan administrasi, unggah dokumen pendukung, dan pantau status serta hasil pemrosesan.</p>
                <a href="{{ route('warga.layanan.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">
                    Buka Layanan Administrasi
                </a>
            </div>
        </section>
    @endif
@endsection

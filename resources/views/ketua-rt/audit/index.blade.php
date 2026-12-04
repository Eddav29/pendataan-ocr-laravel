@extends('layouts.ketua-rt')

@section('title', 'Audit Aktivitas')

@section('content')
    <section class="space-y-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Administrasi</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Audit Aktivitas</h1>
            <p class="mt-1 text-sm text-[#64748B]">Riwayat tindakan tercatat di sistem. Data sensitif dan alamat IP tidak ditampilkan.</p>
        </div>

        <form method="GET" action="{{ route('ketua-rt.audit.index') }}" class="grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="audit-mulai" class="mb-1 block text-sm font-semibold">Tanggal mulai</label>
                <input id="audit-mulai" type="date" name="mulai" value="{{ $filter['mulai'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div>
                <label for="audit-akhir" class="mb-1 block text-sm font-semibold">Tanggal akhir</label>
                <input id="audit-akhir" type="date" name="akhir" value="{{ $filter['akhir'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div>
                <label for="audit-aktor" class="mb-1 block text-sm font-semibold">Aktor</label>
                <input id="audit-aktor" type="search" name="aktor" value="{{ $filter['aktor'] ?? '' }}" maxlength="150" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div>
                <label for="audit-kategori" class="mb-1 block text-sm font-semibold">Kategori</label>
                <select id="audit-kategori" name="kategori" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $item)
                        <option value="{{ $item->value }}" @selected(($filter['kategori'] ?? '') === $item->value)>{{ $item->value }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="audit-aksi" class="mb-1 block text-sm font-semibold">Aksi (teks persis)</label>
                <input id="audit-aksi" type="text" name="aksi" value="{{ $filter['aksi'] ?? '' }}" maxlength="100" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div>
                <label for="audit-target-tipe" class="mb-1 block text-sm font-semibold">Jenis entitas</label>
                <input id="audit-target-tipe" type="text" name="target_tipe" value="{{ $filter['target_tipe'] ?? '' }}" maxlength="50" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div>
                <label for="audit-target-id" class="mb-1 block text-sm font-semibold">ID entitas</label>
                <input id="audit-target-id" type="number" min="1" name="target_id" value="{{ $filter['target_id'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div>
                <label for="audit-hasil" class="mb-1 block text-sm font-semibold">Status hasil</label>
                <input id="audit-hasil" type="text" name="hasil" value="{{ $filter['hasil'] ?? '' }}" maxlength="100" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
            </div>
            <div class="flex flex-wrap items-end gap-2 lg:col-span-4">
                <button type="submit" class="min-h-11 rounded-xl bg-[#0B4677] px-5 text-sm font-bold text-white">Terapkan filter</button>
                <a href="{{ route('ketua-rt.audit.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#1E293B]">Reset</a>
            </div>
        </form>

        <form method="POST" action="{{ route('ketua-rt.audit.export') }}" class="grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 sm:grid-cols-[1fr_auto] sm:items-end">
            @csrf
            @foreach (['mulai', 'akhir', 'aktor', 'kategori', 'aksi', 'target_tipe', 'target_id', 'hasil'] as $key)
                @if (isset($filter[$key]))
                    <input type="hidden" name="{{ $key }}" value="{{ $filter[$key] }}">
                @endif
            @endforeach
            <div>
                <label for="audit-password" class="mb-1 block text-sm font-semibold">Konfirmasi kata sandi untuk ekspor CSV</label>
                <input id="audit-password" type="password" name="kata_sandi_saat_ini" autocomplete="current-password" required class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                @error('kata_sandi_saat_ini')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="min-h-11 rounded-xl border border-[#0B4677] px-5 text-sm font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Ekspor CSV</button>
            <p class="text-xs text-[#64748B] sm:col-span-2">Ekspor dibatasi maksimal 10.000 baris dan dicatat dalam audit.</p>
        </form>

        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white">
            <div class="border-b border-[#E2E8F0] px-5 py-4">
                <h2 class="font-bold text-[#1E293B]">Riwayat tindakan</h2>
                <p class="mt-1 text-sm text-[#64748B]">{{ $log->total() }} catatan; waktu ditampilkan dalam WIB.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#EAF2F8]/60 text-xs uppercase text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Aktor</th>
                            <th class="px-4 py-3">Kategori / aksi</th>
                            <th class="px-4 py-3">Entitas</th>
                            <th class="px-4 py-3">Hasil / metadata aman</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($log as $item)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-3 text-[#64748B]">{{ $item->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB</td>
                                <td class="px-4 py-3 font-medium text-[#1E293B]">{{ $item->nama_aktor }}</td>
                                <td class="px-4 py-3">
                                    <span class="block text-xs text-[#64748B]">{{ $item->kategori->value }}</span>
                                    <span class="font-semibold text-[#1E293B]">{{ $item->aksi }}</span>
                                </td>
                                <td class="px-4 py-3 text-[#1E293B]">{{ $item->target_tipe ?? '—' }}{{ $item->target_id ? ' #'.$item->target_id : '' }}</td>
                                <td class="px-4 py-3 text-[#64748B]">
                                    @php($hasil = $item->nilai_baru['status'] ?? $item->nilai_baru['hasil'] ?? null)
                                    <span class="font-semibold text-[#1E293B]">{{ is_scalar($hasil) ? $hasil : 'Tercatat' }}</span>
                                    @if ($item->nilai_lama !== [] || $item->nilai_baru !== [])
                                        <details class="mt-1">
                                            <summary class="cursor-pointer text-xs font-semibold text-[#0B4677]">Metadata aman</summary>
                                            <pre class="mt-2 whitespace-pre-wrap text-xs">{{ json_encode(['lama' => $item->nilai_lama, 'baru' => $item->nilai_baru], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-[#64748B]">Tidak ada catatan yang cocok dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E2E8F0] px-4 py-4">{{ $log->links() }}</div>
        </section>
    </section>
@endsection
